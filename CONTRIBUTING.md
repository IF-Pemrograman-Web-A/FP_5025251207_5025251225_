# Panduan Kontribusi

## Branch dan pull request

- Kerjakan satu fitur atau perbaikan pada branch tersendiri, misalnya `feat/katalog-produk` atau `fix/validasi-login`.
- Ajukan perubahan melalui pull request (PR) dan minta partner meninjau sebelum digabungkan.

## Commit

Gunakan Conventional Commits, misalnya `feat: tambah katalog produk`, `fix: validasi stok`, atau `docs: lengkapi panduan API`.

## Pembagian tugas awal

| Anggota | Tanggung jawab awal |
| --- | --- |
| Anggota A | Backend dan database |
| Anggota B | Frontend |

Pada fitur berikutnya, anggota bertukar tanggung jawab agar keduanya memahami bagian backend dan frontend.

## Berkas rahasia dan nama folder

- Jangan pernah commit berkas `.env`; gunakan `backend/.env.example` sebagai templat.
- Gunakan nama folder huruf kecil, termasuk `database/`, agar path tetap cocok di server Linux yang membedakan huruf besar dan kecil.
