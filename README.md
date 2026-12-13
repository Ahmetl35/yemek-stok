# Yemek Üretimi ve Stok Planlama Sistemi

Bu proje, yemek üretimi ve stok planlama işlemlerini yönetmek amacıyla geliştirilmiş PHP tabanlı bir web uygulamasıdır.

Sistem; yemek, malzeme, tarif, stok, sipariş ve alışveriş listesi işlemlerini yönetir. Sipariş verilen porsiyon sayısına göre gerekli malzeme miktarlarını hesaplar, stok yeterliliğini kontrol eder ve eksik malzemeleri alışveriş listesine ekler.

## Kullanılan Teknolojiler

- PHP
- HTML
- CSS
- JavaScript
- JSON
- XAMPP
- VS Code
- localStorage

## Projeyi Çalıştırma

1. Proje klasörünü XAMPP'nin `htdocs` klasörüne yerleştirin.

Örnek:

C:\xampp\htdocs\yemek-stok


2. XAMPP üzerinden Apache sunucusunu başlatın.

3. Tarayıcıdan aşağıdaki adresi açın:

http://localhost/yemek-stok/

## Demo Kullanıcı

Kullanıcı adı:

"admin"


Şifre:


"admin123"


Parola sistemde düz metin olarak değil, `password_hash()` ile hashlenmiş şekilde saklanıyor.

## Temel Özellikler

### Yemek Yönetimi
Yemek ekleme, listeleme, güncelleme ve silme işlemleri yapılabilir.

### Malzeme Yönetimi
Sistemde kullanılacak malzemeler eklenebilir, güncellenebilir ve silinebilir.
Malzemelerin miktarı burada tutulmaz. Miktarlar stok bölümünden yönetilir.

### Tarif Yönetimi
Bir yemeğe birden fazla malzeme eklenebilir.
Her tarif malzemesi için gram veya kilogram cinsinden miktar belirlenebilir.

Örneğin:

"
Tavuklu Pilav
- Tavuk: 200 g
- Pirinç: 150 g
- Soğan: 50 g
"

### Stok Yönetimi
Malzemelerin mevcut stok miktarları gram ve kilogram olarak tutulur.
Sistem miktarları arka planda gram cinsinden saklar.

Örneğin:

"
1250 g = 1 kg 250 g
1500 g = 1 kg 500 g
2000 g = 2 kg
"

### Sipariş Yönetimi
Sipariş oluşturulurken seçilen yemek ve porsiyon sayısına göre gerekli malzeme miktarları hesaplanır.
Örneğin bir porsiyon için 200 g tavuk gerekiyorsa:

"6 porsiyon × 200 g = 1200 g"


Sistem bu miktarı stok ile karşılaştırır.
Stok yeterliyse:

- Sipariş oluşturulur.
- Kullanılan miktar stoktan düşülür.

Stok yetersizse:

- Sipariş oluşturulmaz.
- Eksik miktar hesaplanır.
- Eksik malzeme alışveriş listesine eklenir.

### Alışveriş Listesi

Stok yetersiz olduğunda eksik malzemeler otomatik olarak alışveriş listesine eklenir.

Örneğin:

```text
Stok: 500 g
Gereken: 1 kg 200 g
Eksik: 700 g
```

Alışveriş tamamlandığında `Tamamlandı` butonuna basılır ve alınan miktar otomatik olarak stoğa eklenir.

## JSON Dosyaları

Kalıcı veriler `data` klasöründe JSON dosyalarında tutulur.

```text
data/
├── users.json
├── yemekler.json
├── malzemeler.json
├── tarifler.json
├── stok.json
├── siparisler.json
└── alisveris.json
```

Dosyaların görevleri:

- `users.json` → kullanıcı bilgileri
- `yemekler.json` → yemek kayıtları
- `malzemeler.json` → malzeme kayıtları
- `tarifler.json` → yemek tarifleri
- `stok.json` → mevcut stok miktarları
- `siparisler.json` → oluşturulan siparişler
- `alisveris.json` → eks