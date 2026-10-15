# JMD Gold Office

PHP office management prototype with source for customer records, bills, receipts, worker access and owner reporting. The public copy uses a fictional business landing page. Original client addresses, maps, photos and logos have been removed from Git history.

## Status: partially working

The landing page and PHP syntax are verified. The office module is incomplete in this source export: its original database schema and private database bootstrap are not included. It returns an explicit setup response rather than exposing filesystem paths. No working admin dashboard or billing workflow is claimed.

## Run the landing page

`docker build -f Dockerfile.demo -t gold-office-demo .`

`docker run --rm -p 127.0.0.1:8080:80 gold-office-demo`

Open http://localhost:8080/. Office routes return HTTP 503 until deliberately configured. Do not add real identity documents, customer data, private database files or backups to this repository.

## Source areas

- `gold-office/customers/`: customer record screens
- `gold-office/bills/`: bill and receipt screens
- `gold-office/owner/`: reports, shops, worker administration and audit views

Recover and review the schema, install the private configuration outside the web root and validate permissions before attempting the full module.

![Fictional landing page](docs/landing-demo.jpg)

By [Lakshay Walia](https://lakshaywalia.com).
