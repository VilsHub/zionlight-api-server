# Validation

Give the validator a field name, a set of rules with a message each, and the value. Then ask whether everything passed.

## The basics

```php
use vilshub\http\Request;
use vilshub\validator\Validator;

Request::post("/api/signup", function(){
    $validator = new Validator;
    $data      = Request::data();

    $validator->validateInput("name", [
        "trim"     => "",
        "required" => "Enter your name",
        "fullName" => ["Enter your first and last name", "Two names at most", "Each name needs 2 letters or more"]
    ], $data->fromStream("name"));

    $validator->validateInput("email", [
        "required" => "Enter your email",
        "email"    => "That is not an email address"
    ], $data->fromStream("email"));

    if(!$validator->status){
        http_response_code(422);
        echo $validator->errors;
        return;
    }
    echo json_encode(["ok" => true]);
});
```

In a controller, use `$this->validator`, which is ready for you.

- `status` is `true` while nothing has failed.
- `errors` is a **JSON string**, ready to send. Do not pass it to `json_encode()` again.
- Each field stops at its first failing rule. Every field is checked, so the client gets all the messages at once.

```json
{"status":false,"log":[{"name":"email","message":"That is not an email address","location":"bottom"}]}
```

A rule can carry a value after a colon, such as `"maxLength:120"`. Rules run in a fixed order, whatever order you write them in. The [validator reference](../reference/validator.md) lists them all.

## Optional fields

An empty optional field passes `integer`, `float`, `alphaNum`, `fullName`, `noSpace`, `notIn`, `minSize` and `maxSize`. These older rules also fail on an empty value: `minLength`, `email`, `alpha`, `file`, `ext` and `mimeExt`. Skip those yourself:

```php
$site = Request::data()->fromStream("email2");
if($site !== null && $site !== ""){
    $validator->validateInput("email2", ["email" => "That is not an email address"], $site);
}
```

## Text that is not text

JSON can hold a list where you expect text. `minLength`, `maxLength` and `alpha` answer a list with a 500 error instead of a message, so check the type first:

```php
$title = Request::data()->fromStream("title");
if(!is_string($title)) $title = null; //now "required" reports it
```

`trim` only affects the check. The value you hold is unchanged, so trim it yourself before you save it.

## Your own rule

`callBack` takes a function and one or more messages. The function gets the validator and the value:

```php
$validator->validateInput("username", [
    "callBack" => [
        function($validator, $value){
            if($value === "admin") return 1;
            if($value === "root") return 2;
            return true;
        },
        "That name is reserved",
        "That name is not allowed"
    ]
], $username);
```

| It returns | Result |
|---|---|
| `true` | Valid |
| `false` | Invalid, with message 1 |
| A number | Invalid, with the message of that number |

It runs for an empty field too, so it can check one field against another.

## An error that is not a rule

Add a message yourself, for example when the email is already taken:

```php
http_response_code(422);
echo $validator->error("email", "That email is already registered");
```

## Together with vUX

The rules and their meaning match vUX's [FormValidator](https://docs.vilshub.net/vux/reference/form-validator/), and each error names its field, message and the side to show it on (`location`). Check in the browser for quick feedback, and always check again on the server, where it counts.
