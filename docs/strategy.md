# Servio Strategy

## Cilj

Servio treba da omogući korisniku da:

1. izabere vrstu usluge,
2. izabere slobodan datum i vreme,
3. potvrdi rezervaciju,
4. dobije IPS kod za plaćanje,
5. prati status rezervacije i uplate.

Sistem treba da omogući administratoru da:

1. upravlja uslugama, cenama i trajanjem,
2. definiše raspoložive slotove,
3. prati rezervacije i uplate,
4. menja statuse i reaguje na neuspešna ili istekla plaćanja,
5. ima pregled izveštaja i osnovne operativne metrike.

## Trenutno stanje

Projekat je Laravel 13 aplikacija sa početnim CRUD tokom za `reports`.
Postojeća struktura je dobar skeleton, ali domen treba preusmeriti sa prijava na rezervacije i plaćanja.

## Predlog domena

Umesto modela `Report`, centralni domen treba da bude:

- `Service`
  - naziv usluge
  - opis
  - cena
  - trajanje u minutima
  - aktivna/neaktivna
- `ScheduleRule`
  - pravila rada po danima
  - pauze
  - izuzeci i neradni dani
- `Slot`
  - konkretan datum i vreme
  - status: slobodan, rezervisan, istekao, blokiran
- `Booking`
  - korisnički podaci
  - odabrana usluga
  - odabrani termin
  - status: draft, awaiting_payment, paid, expired, canceled, completed
  - ukupna cena
  - vreme isteka rezervacije
- `Payment`
  - veza ka rezervaciji
  - način plaćanja: ips_qr
  - status: pending, paid, failed, expired
  - iznos
  - payment reference / poziv na broj
  - raw payload za IPS generisanje
- `AdminUser`
  - login za administraciju

## Korisnički tok

### 1. Izbor usluge

Korisnik vidi listu usluga sa cenom, trajanjem i kratkim opisom.

### 2. Izbor termina

Nakon izbora usluge sistem prikazuje samo slobodne slotove.
Slot treba privremeno zaključati kada korisnik uđe u finalni korak, da ne dođe do duple rezervacije.

### 3. Unos podataka

Minimalno:

- ime i prezime
- email
- telefon

Po potrebi:

- napomena
- PIB / firma, ako usluga ide ka pravnim licima

### 4. Kreiranje rezervacije

Sistem pravi `Booking` u statusu `awaiting_payment` i vezani `Payment` u statusu `pending`.

### 5. Generisanje IPS koda

Na osnovu rezervacije i plaćanja generiše se IPS QR payload:

- primalac
- račun primaoca
- iznos
- svrha uplate
- šifra plaćanja
- poziv na broj / referenca

Korisnik dobija:

- vizuelni IPS QR
- tekstualne podatke za ručni unos
- rok važenja rezervacije i uplate

### 6. Potvrda uplate

Najbolje rešenje je automatska potvrda ako postoji integracija sa bankom ili eksternim provajderom.
Ako to nije odmah dostupno, prva verzija može imati ručnu potvrdu u admin delu.

## Admin deo

Admin panel treba da ima sledeće celine:

### 1. Dashboard

- broj rezervacija danas
- broj uplata danas
- rezervacije koje čekaju uplatu
- istekle rezervacije

### 2. Usluge

- CRUD za usluge
- cena
- trajanje
- aktivnost

### 3. Kalendar / Slotovi

- pregled po danu i nedelji
- ručno blokiranje termina
- generisanje slotova iz pravila rada

### 4. Rezervacije

- pretraga i filteri
- detalj rezervacije
- promena statusa
- istorija promena

### 5. Plaćanja

- pending / paid / failed / expired
- evidencija IPS referenci
- ručna potvrda za MVP

### 6. Podešavanja

- podaci primaoca za IPS
- broj računa
- šifra plaćanja
- pravila isteka rezervacije
- radno vreme

## Predlog tehničke arhitekture

### Backend

Laravel ostaje glavni backend.
Predlog slojeva:

- Controllers za HTTP tokove
- Form Request klase za validaciju
- Services za poslovnu logiku:
  - `BookingService`
  - `SlotService`
  - `IpsPaymentService`
  - `PaymentStatusService`
- Jobs za istek rezervacija i eventualne asinhrone procese
- Policies za admin dozvole

### Frontend

Za MVP može Blade bez dodatne kompleksnosti.
Ako kasnije treba bogat kalendar i interaktivniji booking flow, može se preći na Livewire ili Inertia.

Pragmatičan izbor za ovaj projekat:

- javni deo: Blade + malo JS
- admin deo: Blade ili Livewire

### Baza

Preporučene tabele:

- `services`
- `schedule_rules`
- `slots`
- `bookings`
- `payments`
- `admins` ili proširen `users` sa rolama
- `booking_status_histories`

## Pravila koja treba definisati rano

Ovo treba zaključati pre implementacije:

1. Da li uplata mora biti automatski potvrđena ili je za početak dovoljna ručna potvrda?
2. Koliko dugo slot ostaje rezervisan dok se čeka uplata?
3. Da li jedan slot pripada tačno jednoj usluzi ili više usluga deli isti kalendar?
4. Da li cena zavisi samo od usluge ili i od termina / trajanja / dodatnih opcija?
5. Da li korisnik mora imati nalog ili ide kao gost?

## Predlog faza

### Faza 1: Domain reset

- ukloniti ili arhivirati `reports` tok
- uvesti modele za usluge, slotove, rezervacije i plaćanja
- pripremiti admin autentikaciju

### Faza 2: Booking MVP

- izbor usluge
- izbor termina
- unos korisničkih podataka
- kreiranje rezervacije

### Faza 3: IPS plaćanje

- generisanje IPS payload-a
- prikaz QR koda
- status `awaiting_payment`
- ručna potvrda uplate iz admin panela

### Faza 4: Admin panel

- usluge
- kalendar slotova
- rezervacije
- plaćanja
- osnovni dashboard

### Faza 5: Automatizacija

- automatsko isticanje neplaćenih rezervacija
- email potvrde
- webhook/integracija za automatsku potvrdu plaćanja

## MVP preporuka

Za prvu isporuku fokus treba da bude:

1. javni booking flow bez korisničkog naloga,
2. admin login,
3. ručno održavanje slotova,
4. IPS QR generisanje,
5. ručna potvrda uplata,
6. automatsko oslobađanje isteklih rezervacija.

To je najmanji funkcionalni sistem koji rešava glavni problem bez preuranjene kompleksnosti.

## Preporučeni sledeći korak

Prvi konkretan razvojni korak treba da bude modelovanje baze i statusa.
Ako krenemo odmah u kod, sledeći task treba da bude:

"Zameni `reports` domen novim booking/payment domenom i postavi osnovni admin + javni booking flow skeleton."
