# YBT STORES POS

A green-and-gold point-of-sale desktop app built with Electron and Vite. The same interface can be previewed in a browser; app data is persisted locally in the browser/Electron profile using localStorage.

## Run in browser

```sh
cd pos
npm install
npm run dev
```

## Run as an Electron desktop app

```sh
cd pos
npm install
npm run desktop
```

## Build a desktop installer

```sh
cd pos
npm install
npm run package
```

`npm run package` creates an installer in `pos/release` for the current platform. For a complete desktop build, package on the platform you are targeting.

## Included features

- Fast checkout with searchable, category-filtered products and basket quantity controls
- Automatic VAT calculation (7.5% default, configurable)
- Cash, transfer and card payment methods
- Sale receipts and transaction history attributed to the cashier
- Inventory, stock status alerts and restocking
- Income, expense, VAT and staff-sales reports with CSV export
- Staff profiles, cashier switching and active staff status
- Store preferences and currency selection
