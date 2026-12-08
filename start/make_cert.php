<?php
// Tworzy lokalny certyfikat HTTPS (samopodpisany) dla adresów tego laptopa.
// Użycie: php make_cert.php <katalog> <adres IP> [<adres IP> ...]

$dir = $argv[1];
$san = 'DNS:localhost,IP:127.0.0.1';
foreach (array_slice($argv, 2) as $ip) {
    $san .= ",IP:$ip";
}

$config = "$dir/openssl.cnf";
file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n[v3]\nsubjectAltName=$san\n"
    . "basicConstraints=CA:FALSE\nextendedKeyUsage=serverAuth\n");

$options = [
    'config'           => $config,
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'digest_alg'       => 'sha256',
    'x509_extensions'  => 'v3',
];
$key = openssl_pkey_new($options);
$csr = openssl_csr_new(['commonName' => 'Centrum Narzedzi'], $key, $options);
$cert = openssl_csr_sign($csr, null, $key, 365, $options, random_int(1, 1000000000));

if (!$cert
    || !openssl_x509_export_to_file($cert, "$dir/cert.pem")
    || !openssl_pkey_export_to_file($key, "$dir/key.pem", null, $options)) {
    fwrite(STDERR, "Nie udalo sie utworzyc certyfikatu: " . openssl_error_string() . "\n");
    exit(1);
}
