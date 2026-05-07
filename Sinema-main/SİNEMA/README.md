# CineReserve (Sinema Rezervasyon Sistemi)

## Proje Adı
CineReserve

## Proje Amacı
Bu proje, modern ve duyarlı (responsive) bir arayüze sahip bir sinema bilet otomasyonu oluşturmayı amaçlamaktadır. Proje, tamamen PHP, HTML, CSS ve JavaScript kullanılarak geliştirilmiştir. Kullanıcılar sisteme üye olabilir, vizyondaki filmleri ve fragmanları görüntüleyebilir ve istedikleri filme koltuk bazlı (Tam, Öğrenci, Çocuk tarifeli) rezervasyon yapabilirler. Sistem mimarisi, verilen klasör yapısı kurallarına sadık kalınarak tasarlanmıştır.

## Kurulum ve Çalıştırma Talimatı
Projenin çalışan bir demosunu ayağa kaldırmak için bilgisayarınızda PHP yüklü olmalıdır. XAMPP, WAMP gibi bir paket kullanabilir veya PHP'nin dahili sunucusunu kullanabilirsiniz. Herhangi bir veritabanı kurulumuna gerek yoktur, veriler JSON dosyasında tutulmaktadır.

1. Terminali (veya Komut İstemini) açın.
2. Proje ana klasörüne (`SİNEMA`) gidin.
3. PHP dahili sunucusunu başlatmak için aşağıdaki komutu çalıştırın:
   ```bash
   php -S localhost:8000
   ```
4. Tarayıcınızı açın ve `http://localhost:8000/src/ui/index.php` adresine giderek projeyi görüntüleyebilirsiniz. Yönetim paneli için `http://localhost:8000/src/ui/admin.php` adresini kullanabilirsiniz.

**Not:** Varsayılan admin hesabı için kullanıcı adı: `enes12` dir. İstediğiniz bir şifre ile kayıt olup `database.json` içinden `admins` listesine ekleyerek de yetki verebilirsiniz.
