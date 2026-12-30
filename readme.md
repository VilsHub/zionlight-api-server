# Zion Light
An MRC (Model Route Controller) PHP framework, for API server


## Installation
It supports composer installation, with link:
```
composer create-project --prefer-dist vilshub/zionlight-api-server yourProjectName dev-master
```

### Quick guide
- After installation, you can start server from CLI with (CD into the project root directory):
  
  ```
  php zlight shine:@3000
  ```
- For more of CLI command, execute:
  
  ```
  php zlight
  ```

  ![Zion light commands](https://i.imgur.com/E8WpQKs.png)

## Features ##
Aside from the conventional features which backend frameworks have, zlight-api-server has the following features:

- Plain SQL Schema builder, and plain SQL query executor. (No ORM, only SQL skills required)
- Queries Bank. All queries for a particular model gets stored in a single bank file for easy management
- Table data export and import, via CLI
- Project initialization wizard (Via CLI). Used when creating project, or when setting up a cloned project
- And more....

## Documentation ##

Read it at [docs.vilshub.net/zlas](https://docs.vilshub.net/zlas/). The pages are in this repository too, under [doc](doc/README.md).

## Update the framework
```bash
composer update vilshub/zionlight-core
```
The framework is the package [vilshub/zionlight-core](https://github.com/VilsHub/zionlight-core). An update changes none of your own files.
