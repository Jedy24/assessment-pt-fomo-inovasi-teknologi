# Online Store & Hidden Item Assessment

---
## Running the Application
Start the PHP development server:
```bash
php -S localhost:8000
```
---

## Online Store API
Masuk ke folder project:
```bash
cd online-store
```
### Initialize Database
Jalankan migration untuk membuat database dan tabel yang dibutuhkan:
```bash
php migrate.php
```
### API Endpoints
| Method | Endpoint             |
| ------ | -------------------- |
| GET    | `/api/products`      |
| GET    | `/api/products/{id}` |
| POST   | `/api/products`      |
| PUT    | `/api/products/{id}` |
| DELETE | `/api/products/{id}` |

APIDOG documentation: https://c58bvieclo.apidog.io/get-37611396e0

---
### Race Condition Test
Untuk menguji race condition pada endpoint order:
```bash
php test-race-condition.php <total_requests> <quantity> <product_id>
```
Example:
```bash
php test-race-condition.php 200 30 1
```

Keterangan:
* `total_requests` : jumlah request yang dikirim secara bersamaan
* `quantity` : jumlah item yang dipesan per request
* `product_id` : ID produk yang akan diuji
---

## Hidden Item Game
Masuk ke folder hidden item:
```bash
cd hidden-item
```
Jalankan program:
```bash
php game.php
```
