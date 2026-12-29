# Encryption

Some data must be read again later, but not by someone who gets hold of the database: a bank account number, a key of another service. `Crypt` seals it with a key that is only in your `.env`.

> [!IMPORTANT]
> Never encrypt passwords. [Hash them](sessions-and-access.md), so that nobody can read them back, you included.

## Make the key

```bash
php zlight create:key
```

This writes `APP_KEY` in `.env`. Keep a copy somewhere safe: without the key, what it encrypted is lost. Each machine has its own key, so data moved to another server needs its key there too.

## Encrypt and decrypt

```php
$sealed = Crypt::encrypt("0123456789");

$number = Crypt::decrypt($sealed); // "0123456789"
```

`decrypt()` returns `null` when the text was changed, was cut short or was sealed with another key. Check for that before you use it.

Only text can be encrypted. Turn anything else into text first:

```php
$sealed = Crypt::encrypt(json_encode(["bank" => "First", "number" => "0123456789"]));

$account = json_decode((string) Crypt::decrypt($sealed), true);
```

The same text gives another result every time, so you cannot search for it in the database. The result is longer than the text, by a third and about 67 characters. Give its column room, such as `TEXT`.

## Say what it is for

Someone who can write in your database could copy the sealed number of one user to another. Give both calls a purpose, and it opens only there:

```php
$sealed = Crypt::encrypt("0123456789", "bank account of user 7");

Crypt::decrypt($sealed, "bank account of user 7"); // "0123456789"
Crypt::decrypt($sealed, "bank account of user 8"); // null
```

The purpose is not secret and is not stored, so use something you can write again, such as the user's id.

## Change the key

```bash
php zlight create:key --replace
```

The new key encrypts from now on. The old one moves to `APP_OLD_KEYS` and still decrypts. To retire it, decrypt and encrypt each stored text again, with a [command of your own](commands.md), then empty `APP_OLD_KEYS`.

## Good to know

- It is AES-256-GCM, from PHP's `openssl` extension.
- [Tests](testing.md) use a key of their own, in `.env.testing`.
- The key protects a stolen database or backup. Someone who can read the files of your site can read the key too.
