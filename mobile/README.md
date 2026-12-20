# Auflow Mobile (Flutter Android)

Aplikasi Android untuk **Kasir** dan **Kurir** CV. Aufa (Sprint 4, dimulai pada US-23).

## Menjalankan Secara Lokal

1. Pastikan backend Laravel aktif, misalnya:
   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```
2. Masuk ke folder `mobile/` dan jalankan:
   ```powershell
   flutter pub get
   flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000
   ```
   - `http://10.0.2.2:8000` adalah default untuk Android Emulator.
   - Jika memakai perangkat Android fisik di jaringan Wi-Fi yang sama, ganti dengan IP LAN laptop (mis. `http://192.168.1.10:8000`).

## Pengujian & Analisis Statis

```powershell
flutter analyze
flutter test
```
