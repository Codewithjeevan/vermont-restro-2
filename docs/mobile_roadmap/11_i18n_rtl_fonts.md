# 11 · Languages, RTL, PDF fonts

## Where it stands
- English is complete.
- Arabic has about 25 strings translated and flips to RTL. French and Spanish have about 10 each; the rest fall back to English.
- PDFs (receipt, KOT) use Helvetica, so Arabic prints as boxes.

## Work
- **Translate all ARB keys** for ar / fr / es. Reuse the web's `application/language/<lang>/*_lang.php` terms so both apps say the same thing.
- **Language source:** take the default language from `tbl_users.language` (in `/me`); the user can override it in the sidebar.
- **PDF fonts:** embed Noto Sans + Noto Naskh Arabic (subset) and use RTL text direction when the content is Arabic.
- **ESC/POS:** Arabic needs printer-side code page 864 / 1256, or printing as an image. Add "print as image" for receipts and KOTs on printers that can't do Arabic.
- **Formats:** numbers and dates use the company format (already done); check the RTL mirroring of the money position.

## Done when
Every screen is translated in all 4 languages; Arabic receipts and KOTs are readable on PDF and on the printer.
