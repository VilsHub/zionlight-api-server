# Sign in with Google and others

Let visitors sign in with an account they have. The package [league/oauth2-client](https://oauth2-client.thephpleague.com) talks to the other site, and `SocialLogin` makes sure that the visitor who comes back is the one you sent.

## Prepare

1. Install the package for the site you want, such as Google:

   ```bash
   composer require league/oauth2-google
   ```

2. Register your site with Google. You get an id and a secret, for `.env`:

   ```ini
   GOOGLE_ID     =  1234.apps.googleusercontent.com
   GOOGLE_SECRET =  abc
   ```

3. Give Google the address the visitor comes back to: `https://api.example.com/api/google/back`.

## Write the two routes

```php
Request::get("/api/google", "Google@start");
Request::get("/api/google/back", "Google@back");
```

```php
class Google extends Controller
{
    private function provider(){
        return new League\OAuth2\Client\Provider\Google([
            "clientId"     => getAppEnv("GOOGLE_ID"),
            "clientSecret" => getAppEnv("GOOGLE_SECRET"),
            "redirectUri"  => "https://api.example.com/api/google/back",
            "pkceMethod"   => "S256"
        ]);
    }
    public function start(){
        SocialLogin::start($this->provider(), "google");
    }
    public function back(){
        $account = SocialLogin::finish($this->provider(), "google");
        if($account === null) redirectAndExit("https://app.example.com/login");

        $user = $this->loader->loadModel("users")->fromGoogle($account["id"], $account["details"]);
        session_regenerate_id(true);
        Session::set("user_id", $user["id"]);
        redirectAndExit("https://app.example.com");
    }
}
```

A link from your app to `/api/google` starts it. `finish()` returns `null` when the visitor said no, waited more than ten minutes, or did not start here.

| Key | Holds |
|---|---|
| `id` | The visitor's id at the other site. It never changes |
| `details` | What the site tells: name, email and more |
| `token` | For more questions to that site. Store it only if you need it, and [encrypt](encryption.md) it |

> [!WARNING]
> Find the user by the name of the site and `id` together, kept in a table of yours. An email address alone is not proof: some sites do not check it, and someone else's account would open.

## In your tests

[Tests](testing.md) never reach the other site. Say who signs in, then come back with the state it was sent:

```php
$this->answer("social-login:google", ["id" => "77", "details" => ["email" => "ada@example.com"]]);

$sent = $this->get("/api/google")->headers["location"];
parse_str(parse_url($sent, PHP_URL_QUERY), $query);
$this->get("/api/google/back?code=any&state=".$query["state"])->assertStatus(302);
```

## Good to know

- Other sites work the same way. The package's own list names the ones there are, and `GenericProvider` fits the rest.
- With `session.cookie_samesite = Strict` the visitor comes back without a session, so use `Lax`.
