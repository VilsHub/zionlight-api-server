# Translations

Write the texts of your API once for each language, and `t()` returns the one the visitor reads.

## The files

Each language is a file in `lang/`, named by its code: `en.php`, `fr.php`, `pt-BR.php`. All have the same keys:

```php
return [
    "welcome" => "Bienvenue, {name}",
    "cart"    => [
        "empty" => "Votre panier est vide",
    ],
];
```

## Use a text

```php
echo json_encode(["message" => t("welcome", ["name" => $user["name"]])]);
```

`t()` does not escape HTML. In the HTML of a mail, put `htmlspecialchars()` around it.

A text the language lacks comes from the site's first language. When that lacks it too, you get the key.

## Choose the language

`language` in `config/app.php` is the first language of the site, `en` unless you change it. To follow the visitor's browser instead:

```php
Lang::fromVisitor();
```

Put that line at the top of `http/api.php`, so that it runs for every route.

| Call | Does |
|---|---|
| `t($key, $values)` | The text in the language in use |
| `Lang::get($key, $values, "fr")` | The text in one language, such as for a [mail](mail.md) |
| `Lang::has($key)` | Whether the language in use has it |
| `Lang::language()` | The code of the language in use |
| `Lang::languages()` | The codes there are files for |
| `Lang::use($code)` | Changes the language for this request |

## One or many

Give the forms of a text as a list, and pass `count`:

```php
"items" => ["0" => "No items", "one" => "{count} item", "other" => "{count} items"],
```

```php
t("items", ["count" => 3]); // 3 items
```

A number written out, such as `"0"`, wins. The names of the forms are `zero`, `one`, `two`, `few`, `many` and `other`, and each language uses some of them: Russian has `one`, `few` and `many`, and Yoruba only `other`. Always give `other`, which is used when a form is missing.

## Good to know

- Dates and numbers are not translated. PHP's `intl` extension does that.
