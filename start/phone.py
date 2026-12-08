"""Tryb z telefonem: serwer PHP na laptopie + HTTPS w sieci lokalnej (bez internetu).

Kamera w telefonie działa tylko przez HTTPS, a wbudowany serwer PHP go nie obsługuje,
więc ten skrypt przyjmuje połączenia HTTPS i przekazuje je do PHP.
Użycie: python phone.py <ścieżka do php.exe>
"""
import http.client
import ipaddress
import socket
import ssl
import subprocess
import sys
import time
import webbrowser
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
CERT_DIR = ROOT / "start" / ".cert"
PHP_PORT = 8000
HTTPS_PORT = 8443
MAX_BODY = 5 * 1024 * 1024


def lan_addresses():
    """Adresy laptopa w sieci lokalnej, najbardziej prawdopodobne na początku."""
    found = {info[4][0] for info in socket.getaddrinfo(socket.gethostname(), None, socket.AF_INET)}

    def rank(ip):
        if ip.startswith("192.168.56."):
            return 3  # karta VirtualBox, telefon jej nie widzi
        if ip.startswith("192.168.") or ip.startswith("172.20.10."):
            return 0  # zwykłe Wi-Fi / hotspot z telefonu
        if ip.startswith("172."):
            return 1
        return 2  # np. VPN

    return sorted((ip for ip in found
                   if ipaddress.ip_address(ip).is_private and not ip.startswith(("127.", "169.254."))),
                  key=lambda ip: (rank(ip), ip))


def make_certificate(php, addresses):
    CERT_DIR.mkdir(exist_ok=True)
    marker = CERT_DIR / "addresses.txt"
    wanted = ",".join(addresses)
    if (CERT_DIR / "cert.pem").exists() and marker.exists() and marker.read_text() == wanted:
        return
    subprocess.run([php, "-d", f"extension_dir={Path(php).parent / 'ext'}", "-d", "extension=openssl",
                    str(ROOT / "start" / "make_cert.php"), str(CERT_DIR), *addresses], check=True)
    marker.write_text(wanted)


class Proxy(BaseHTTPRequestHandler):
    timeout = 30

    def forward(self):
        length = int(self.headers.get("Content-Length") or 0)
        if length > MAX_BODY:
            self.send_error(413)
            return
        body = self.rfile.read(length) if length else None
        skip = {"connection", "keep-alive", "accept-encoding"}
        headers = {k: v for k, v in self.headers.items() if k.lower() not in skip}
        php = http.client.HTTPConnection("127.0.0.1", PHP_PORT, timeout=30)
        try:
            php.request(self.command, self.path, body=body, headers=headers)
            response = php.getresponse()
            data = response.read()
        except OSError:
            self.send_error(502)
            return
        finally:
            php.close()
        self.send_response(response.status)
        for key, value in response.getheaders():
            if key.lower() not in {"connection", "transfer-encoding", "content-length", "server", "date"}:
                self.send_header(key, value)
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        if self.command != "HEAD":
            self.wfile.write(data)

    do_GET = do_POST = do_HEAD = forward

    def log_message(self, *args):
        pass


class Server(ThreadingHTTPServer):
    daemon_threads = True
    allow_reuse_address = False

    def handle_error(self, request, client_address):
        pass  # przerwane połączenia (np. telefon przed zaakceptowaniem certyfikatu) są normalne


def port_busy(port):
    with socket.socket() as s:
        s.settimeout(0.5)
        return s.connect_ex(("127.0.0.1", port)) == 0


def main():
    php = sys.argv[1]
    for port in (PHP_PORT, HTTPS_PORT):
        if port_busy(port):
            sys.exit(f"Port {port} jest zajęty - zamknij poprzednie okno z serwerem i spróbuj ponownie.")
    addresses = lan_addresses()
    if not addresses:
        sys.exit("Laptop nie jest w żadnej sieci. Połącz go z Wi-Fi lub hotspotem telefonu.")
    make_certificate(php, addresses)

    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(CERT_DIR / "cert.pem", CERT_DIR / "key.pem")
    server = Server(("0.0.0.0", HTTPS_PORT), Proxy)
    # Uzgadnianie TLS w wątku obsługi, żeby jedno wolne połączenie nie blokowało pozostałych.
    server.socket = context.wrap_socket(server.socket, server_side=True, do_handshake_on_connect=False)

    php_server = subprocess.Popen(
        [php, "-d", "display_errors=0", "-d", "date.timezone=Europe/Warsaw",
         "-S", f"127.0.0.1:{PHP_PORT}", "-t", str(ROOT / "centrum-narzedzi"), str(ROOT / "start" / "router.php")],
        stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    time.sleep(0.5)

    print()
    print(f"  NA LAPTOPIE:  http://localhost:{PHP_PORT}/")
    print(f"  NA TELEFONIE: https://{addresses[0]}:{HTTPS_PORT}/")
    for other in addresses[1:]:
        print(f"        (gdyby nie działał, spróbuj: https://{other}:{HTTPS_PORT}/)")
    print()
    print("  Telefon i laptop muszą być w tej samej sieci. Telefon ostrzeże o certyfikacie:")
    print("  wybierz 'Zaawansowane' -> 'Przejdź do strony'. VPN na laptopie wyłącz.")
    print("  Okna nie zamykaj. Koniec: Ctrl+C.")
    print(flush=True)

    webbrowser.open(f"http://localhost:{PHP_PORT}/")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        php_server.terminate()


if __name__ == "__main__":
    main()
