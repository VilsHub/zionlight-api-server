# Validator

Every rule and method of `Validator`. The [validation guide](../guides/validation.md) shows how to use it.

```php
use vilshub\validator\Validator;

$validator = new Validator;
$validator->validateInput($name, $rules, $value, $location);
```

| Argument | Meaning |
|---|---|
| `$name` | The field's name, repeated in the error |
| `$rules` | Rule keys with their messages |
| `$value` | The value, or an entry of `$_FILES` for the file rules |
| `$location` | Optional: `bottom` (the default), `left` or `right`, for vUX to place the message |

## Rules

They run in this order, and the first failure ends the check of that field.

| Rule | Fails when |
|---|---|
| `trim` | Never. Spaces at both ends are ignored by the rules after it |
| `required` | The value is empty. A list always fails, unless it is an upload with a chosen file |
| `minLength:8` | The text is shorter |
| `maxLength:120` | The text is longer |
| `email` | It is not an email address |
| `alpha` | It has anything but the letters A to Z. Spaces fail |
| `alphaNum` | It has anything but letters A to Z, digits and spaces |
| `integer` | It is not all digits. A sign fails |
| `fullName:3` | See below. The number is the most names allowed, 2 by default |
| `float` | It is not digits, a point and digits. `12.5` passes, `12` fails |
| `noSpace` | It contains a space |
| `notIn:admin root` | It **contains** one of the words, separated by spaces. `myadmin` fails |
| `callBack` | Your function says so |
| `file` | No file was uploaded |
| `mimeExt:png` | The file's contents are not of that type |
| `ext:png` | The file's name does not end in that extension |
| `minSize:10KB` | The file is smaller |
| `maxSize:2MB` | The file is larger, or PHP refused it for its size |

Lengths count bytes, so a letter with an accent counts as two or more.

Sizes take `B`, `KB`, `MB` or `GB`, counted in 1024s, or a plain number of bytes. They are measured on the uploaded file, not taken from the client.

`ext` and `mimeExt` take **one** extension and one file each. `mimeExt` knows `png`, `jpg`, `jpeg`, `svg`, `gif`, `xlsx`, `xls`, `docx`, `doc`, `7z`, `pdf`, `mp3`, `wav`, `mp4`, `psd`, `ai`, `txt`, `sql`, `csv`, `cur` and `ttf`.

A rule that does not exist, or has a bad value such as `maxSize:big`, is an error in your code and answers 500.

### fullName

Takes three messages: too few names, too many names, and a name shorter than two letters.

```php
"fullName:3" => ["Enter your first and last name", "Three names at most", "Each name needs 2 letters or more"]
```

### callBack

Takes a function and its messages. The function is called with the validator and the value. It returns `true` for valid, `false` for message 1, or the number of the message.

## Message types

A message can start with `w:` (warning) or `s:` (success). From `alphaNum` to `callBack`, and for `minSize` and `maxSize`, such a message ends the check but leaves the field valid, and it is not sent. The other rules count every message as an error.

## Results

| Member | What it gives |
|---|---|
| `status` | `true` when nothing has failed |
| `errors` | The errors as a JSON string |
| `error($name, $message, $location)` | Adds an error, and returns the JSON string |

One validator collects the errors of every `validateInput()` call. Make a new one for an unrelated check.
