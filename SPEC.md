# Product Spec — ClearLedger: Accounting & EU OSS Export for WooCommerce

**Slug (WordPress.org):** `clearledger-accounting-export-for-woocommerce`  
**Architektura:** 100 % read-only PHP plugin pro WordPress 6.2+ & WooCommerce 8.0+ (nativní HPOS & Checkout Blocks kompatibilita)  
**Náklady:** 0 Kč vstupně, 0 Kč provozně, 0 externích API

## Problém, který řešíme
Majitelé WooCommerce e-shopů a jejich účetní každý měsíc a kvartál bojují s tím, že výchozí WooCommerce reporty:
1. Neobsahují čistý účetní rozpis po řádcích (objednávky vs. dobropisy, základ daně, DPH, doprava, slevy, IČO/DIČ a rozlišení B2B vs. B2C).
2. Neřeší přehledně evropský limit **€10 000 pro EU OSS (One Stop Shop)** a rozpis prodejů + vybrané DPH podle členských států EU.
3. Rozbíjejí se v Excelu v Evropě (chybějící UTF-8 BOM a oddělovač středník `;`) nebo padají na paměti u velkých HPOS obchodů.

## Fáze 1 — Free MVP (WordPress.org, bez IČO)
1. **Clean Accountant CSV Exporter (HPOS-native)**
   - Rychlé předvolby období: Tento měsíc, Minulý měsíc, Q1–Q4, Tento rok, Vlastní rozsah.
   - Volba stavů objednávek (`completed`, `processing`, `refunded`, `on-hold`) + volba samostatných záporných řádků pro dobropisy (Refunds).
   - Automatická detekce DIČ/VAT ID ze známých EU VAT pluginů (WPFactory, Aelia, YITH, WooCommerce EU VAT Number) a označení `B2B` vs `B2C`.
   - Streamovaný export po dávkách (200 objednávek/dávka) bez zatížení paměti.
   - Excel-ready volby: UTF-8 BOM + výběr oddělovače (`,` nebo `;`) + ochrana proti CSV Formula Injection.
2. **EU OSS €10,000 Threshold & Country Breakdown Dashboard**
   - Výpočet přeshraničních B2C čistých prodejů v rámci EU-27 za aktuální kalendářní rok (automaticky vylučuje domácí zemi e-shopu a B2B reverse-charge objednávky).
   - Vizuální ukazatel čerpání limitu €10 000 + stavový štítek (Safe / Approaching / Exceeded).
   - Přehledná tabulka podle EU zemí za zvolené období (počet objednávek, dobropisy, základ daně, vybrané DPH, celkem s DPH) + 1-click CSV export tohoto souhrnu.
3. **Pro Early Access Waitlist (Validace bez IČO)**
   - Transparentní záložka s náhledem připravovaných Pro funkcí a tlačítkem na externí waitlist (GitHub Pages / formulář) se slevou 50 % pro zakládající uživatele.

## Fáze 2 — Plánovaná Pro verze (po validaci a založení vedlejšího IČO)
*Cílová cena:* **\$59/rok** (nebo **\$89 early-bird lifetime**) přes Lemon Squeezy / Freemius (Merchant of Record).
- Kvartální **EU OSS Official CSV & EC Sales List (Souhrnné hlášení B2B)** s převodem měn dle kurzů ECB.
- **Účetní presety** jedním klikem: Xero, QuickBooks Online, DATEV / EU účetní formát.
- **Plánované automatické odesílání (Scheduled Auto-Email)** měsíčního/kvartálního exportu přímo na e-mail účetní.
- **Vlastní mapování sloupců a uložené exportní profily**.

## Validační metrika (30–45 dní od publikace na WP.org)
- **Go:** ≥ 80–100 aktivních instalací NEBO ≥ 10–15 reálných zájemců na Pro Waitlist → zapínáme Pro verzi.
- **Pivot:** Po 1 kole úprav ASO (název, popis, screenshoty) bez organické trakce do 45 dní → přecházíme na záložní **Návrh A (WooCommerce EU GPSR Compliance)**.
