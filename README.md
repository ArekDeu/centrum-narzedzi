# Centrum Narzędzi

Aplikacja do inwentaryzacji i etykiet. Działa na jednym laptopie z Windows, bez internetu.

## Uruchomienie

1. Potrzebne jest PHP (np. rozpakowane do `C:\php` albo w folderze Pobrane).
2. Dwuklik na **`START.bat`**. Otworzy się strona `http://localhost:8000/`.
3. Dane do pokazu (pliki Excel i kody QR): `http://localhost:8000/demo/`.

## Pokaz z telefonem

1. Laptop i telefon w tej samej sieci. Bez Wi-Fi: włącz hotspot w telefonie i połącz z nim laptopa
   (transmisja danych nie jest potrzebna).
2. Wyłącz VPN na laptopie i dwuklik na **`START-TELEFON.bat`** (potrzebny Python 3).
3. Jeśli Windows zapyta o zaporę, zezwól na dostęp.
4. Na telefonie otwórz adres `https://...:8443/` wypisany w oknie. Przy ostrzeżeniu o certyfikacie:
   *Zaawansowane → Przejdź do strony*.

## Scenariusz pokazu

1. **Etykiety:** Generator Etykiet → wpisz UPC ze strony `demo` → Enter → Drukuj
   (w oknie druku można wybrać „Zapisz jako PDF”).
2. **Panel:** Panel Inwentaryzacji → wgraj `demo/stan_demo_1.xlsx`. Pojawi się tabela i kod sesji.
3. **Skaner:** na telefonie (albo w drugim oknie) Skaner → wpisz kod → skanuj kody ze strony `demo`.
   Bez kamery: pole „Dodaj ręcznie” w panelu.
4. **Podpisy:** w panelu „Generuj Raport PDF”, potem Panel Podpisu (telefon albo drugie okno)
   → ten sam kod → dwa podpisy → Wyślij. Panel pobierze PDF.
5. **Excel:** „Pobierz raport Excel”.

Panelu nie odświeżaj w trakcie pokazu: dostanie nowy kod i wyczyści skany.

## Foldery

| Folder | Zawartość |
|---|---|
| `centrum-narzedzi/` | aplikacja (`vendor/` to biblioteki JavaScript trzymane lokalnie, `demo/` to dane do pokazu) |
| `start/` | pliki pomocnicze skryptów startowych |
| `docs/` | sprawozdanie i diagramy |
