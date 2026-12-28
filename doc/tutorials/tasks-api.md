# Build a tasks API

Build a small API that lists, creates, updates and deletes tasks in MySQL, with validated input and proper status codes. It uses every layer once: schema, queries bank, model, controller and routes.

## What you will build

| Request | Does | Answers |
|---|---|---|
| `GET /api/tasks` | Lists the tasks | 200 |
| `GET /api/tasks/1` | Shows one | 200, or 404 |
| `POST /api/tasks` | Creates one | 201, or 422 |
| `PUT /api/tasks/1` | Replaces its title and state | 200, 404 or 422 |
| `DELETE /api/tasks/1` | Deletes it | 204, or 404 |

Start from a [new project](../get-started/installation.md) with its database connected: `php zlight current:db` should name your database.

## 1. The table

```bash
php zlight create:schema tasks -create.table tasks
```

This writes a template. Replace the contents of `setup/schemas/tasks.sql`:

```sql
-- Table name:tasks
CREATE TABLE IF NOT EXISTS `tasks` (
  `id` int NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `title` varchar(120) NOT NULL,
  `done` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Keep the first line: the tools read the table's name from it. Then build the table:

```bash
php zlight build:schema tasks
```

## 2. The queries

```bash
php zlight create:queriesBank Tasks
```

Replace the contents of `app/lib/classes/application/queries/TasksQueries.php`. Each method returns one statement, with a `?` for every value:

```php
<?php
class TasksQueries
{
    public static function all(){
        return "SELECT `id`, `title`, `done`, `created_at` FROM `tasks` ORDER BY `id` DESC";
    }
    public static function find(){
        return "SELECT `id`, `title`, `done`, `created_at` FROM `tasks` WHERE `id` = ?";
    }
    public static function add(){
        return "INSERT INTO `tasks` SET `title` = ?";
    }
    public static function update(){
        return "UPDATE `tasks` SET `title` = ?, `done` = ? WHERE `id` = ?";
    }
    public static function remove(){
        return "DELETE FROM `tasks` WHERE `id` = ?";
    }
}
```

## 3. The model

```bash
php zlight create:model Tasks
```

Replace the contents of `app/lib/classes/application/models/TasksModel.php`:

```php
<?php
class TasksModel extends Model
{
    private $queries;

    function __construct(Loader $loader){
        parent::__construct($loader);
        $this->queries = $this->loader->loadQueriesBank("tasks");
    }

    public function all(){
        $run = $this->db->run($this->queries::all());
        return array_map([$this, "shape"], $run["data"] ?: []);
    }
    public function find($id){
        $task = $this->db->getRecord($this->queries::find(), [$id]);
        return $task === null ? null : $this->shape($task);
    }
    public function add($title){
        $run = $this->db->run($this->queries::add(), [$title]);
        return $this->find($run["lastInsertId"]);
    }
    public function update($id, $title, $done){
        $this->db->run($this->queries::update(), [$title, (int) $done, $id]);
        return $this->find($id);
    }
    public function remove($id){
        return $this->db->run($this->queries::remove(), [$id])["rowCount"] > 0;
    }

    private function shape($task){
        $task["done"] = (bool) $task["done"]; //MySQL stores it as 0 or 1
        return $task;
    }
}
```

`$run["data"]` is an empty string when nothing was found, so `?: []` turns that into an empty list.

## 4. The controller

```bash
php zlight create:controller Tasks
```

Replace the contents of `app/lib/classes/application/controllers/Tasks.php`:

```php
<?php
use vilshub\validator\Validator;
use vilshub\http\Request;

class Tasks extends Controller
{
    private $tasks;

    function __construct(Loader $loader, Request $request, Session $session, Validator $validator){
        parent::__construct($loader, $request, $session, $validator);
        $this->tasks = $this->loader->loadModel("tasks");
    }

    public function index(){
        echo json_encode(["tasks" => $this->tasks->all()]);
    }

    public function show($id){
        $task = $this->tasks->find($id);
        if($task === null) return $this->notFound();
        echo json_encode($task);
    }

    public function create(){
        $title = $this->readTitle();
        if(!$this->validator->status) return $this->invalid();

        http_response_code(201);
        echo json_encode($this->tasks->add($title));
    }

    public function update($id){
        if($this->tasks->find($id) === null) return $this->notFound();

        $title = $this->readTitle();
        $done  = Request::data()->fromStream("done");
        $this->validator->validateInput("done", [
            "callBack" => [fn($validator, $value) => is_bool($value), "Must be true or false"]
        ], $done);
        if(!$this->validator->status) return $this->invalid();

        echo json_encode($this->tasks->update($id, $title, $done));
    }

    public function remove($id){
        if(!$this->tasks->remove($id)) return $this->notFound();
        http_response_code(204);
    }

    private function readTitle(){
        $title = Request::data()->fromStream("title");
        $title = is_string($title) ? trim($title) : null; //JSON may hold a number or a list
        $this->validator->validateInput("title", [
            "required"      => "Enter a title",
            "maxLength:120" => "Use 120 characters or fewer"
        ], $title);
        return $title;
    }
    private function notFound(){
        ErrorHandler::respond(404, "Task not found", 1001);
    }
    private function invalid(){
        http_response_code(422);
        echo $this->validator->errors;
    }
}
```

The controller never touches SQL, and the model never touches the request. Each stays easy to change on its own.

## 5. The routes

Replace the contents of `http/api.php`:

```php
<?php
use vilshub\http\Request;

Request::get("/api/tasks", "Tasks@index");
Request::get("/api/tasks/{^[0-9]+$}", "Tasks@show");
Request::post("/api/tasks", "Tasks@create");
Request::put("/api/tasks/{^[0-9]+$}", "Tasks@update");
Request::delete("/api/tasks/{^[0-9]+$}", "Tasks@remove");
```

## Try it

Start the server with `php zlight shine:@3000`, then in another terminal:

```bash
curl -X POST -d '{"title":"Write the docs"}' http://localhost:3000/api/tasks
```

```json
{"id":1,"title":"Write the docs","done":false,"created_at":"2026-12-28 10:15:00"}
```

```bash
curl -X PUT -d '{"title":"Write the docs","done":true}' http://localhost:3000/api/tasks/1
curl http://localhost:3000/api/tasks
curl -i -X DELETE http://localhost:3000/api/tasks/1
```

Now send something wrong:

```bash
curl -i -X POST -d '{"title":"  "}' http://localhost:3000/api/tasks
```

It answers status 422, with a list you can show beside the form's fields:

```json
{"status":false,"log":[{"name":"title","message":"Enter a title","location":"bottom"}]}
```

`GET /api/tasks/99` answers 404 with `{"error":"Task not found","code":1001}`. Your own code, `1001`, lets a client tell "no such task" from "no such route", which has the code `404`.

## Fill it with sample data

```bash
php zlight create:seeder tasks --table-name=tasks --record-size=25
```

In `setup/seeders/tasks.php`, add the columns after the `$fake` line:

```php
$data = [
    "title"      => $fake->text($recordSize, "chars:40"),
    "created_at" => $fake->dateTime($recordSize, "format:Y-m-d H:i:s")
];
```

```bash
php zlight seed:db tasks
```

## Next

- Only let signed-in users in: [Sessions and access](../guides/sessions-and-access.md).
- Put it online: [Deployment](../guides/deployment.md).
