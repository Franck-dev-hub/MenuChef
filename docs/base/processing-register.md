---
name: processing-register
description: "The personal data the base and its options process: the start of the project's GDPR register."
---

# Processing register

The GDPR asks the publisher to keep a register of each processing of personal data (article 30).\
This note lists those the base brings.\
The project copies it into its own register, kept outside this folder, and adds what it processes
itself.

| Processing | Option | Data | Purpose | Legal basis | Kept |
|---|---|---|---|---|---|
| Accounts | auth | email, username, password hash, avatar colour, sign-up and last login dates | run the account | contract | while the account exists |
| Two-factor | auth | TOTP secret, backup code hashes | protect the account | contract | until turned off or the account goes |
| Sessions | auth | session id, remember-me cookie | keep the account signed in | contract | 30 days at most |
| Security log | auth | email typed, IP, event | stop attacks | legitimate interest | 90 days |
| Access log | none, always there | IP, URL, date, status | trace an attack | legitimate interest | 6 months |
| Devices | auth | browser and system names, hash of the device cookie or app token, last use | list the signed-in devices, warn of a new one | contract | 30 days after the last use |
| Deletions | auth | account, due date | delete the account 30 days after it asks, unless it logs in | contract | until done or cancelled |
| Inactivity | auth | account, date of the warning | delete accounts unused for 3 years | legitimate interest | 30 days, then the account goes |
| Mails | auth | email, reset or confirmation link, security alert | reset a password, confirm an email, warn of a change | contract | not kept |
| Feature interest | interest | account, features not built yet it saw, the page and count, its answer | choose what to build next | legitimate interest | while the account exists |
| Use counts | back-office | account and day it opened the app | count active accounts | legitimate interest | 13 months |
| Admin log | back-office | admin's email, fields changed | answer who changed what | legitimate interest | 1 year |
| Data export | back-office | the account's data, the admin who took it | answer an access request | legal obligation | the log line, 1 year |

- Recipients: the publisher only. The host stores the data, see the legal notice.
- Rights: export by the account itself from Settings or from the back office, deletion by the account itself from Settings, or by an admin.
- Transfers outside the EU: none from the base. A project that adds a provider names it here.
- The leak check of passwords sends 5 characters of a SHA-1 hash, nothing that names the account.

## Revisit if

- An option starts storing a new kind of personal data, or keeps one longer.
