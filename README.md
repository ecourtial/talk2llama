# Talk2Llama

[![Symfony](https://github.com/ecourtial/talk2llama/actions/workflows/symfony.yaml/badge.svg)](https://github.com/ecourtial/talk2llama/actions/workflows/symfony.yaml)

- A basic web application to interact with Ollama.
- You can chat with Ollama.
- Select a model.
- Each chat keeps the conversation history in the database.
- The conversation history is sent at each request.

## Stack

- MySQL.
- PHP 8.5.
- Symfony 7.4.
- Docker with compose.
- Adminer.

Note: the docker container for Ollama is not provided by default, but you can enable it
in the docker-compose.yml file.

## Installation

1. Duplicate the .env.dist file and rename it to .env.
2. Duplicate the /app/.env.dist file and rename it to /app/.env.
3. Run _make start_ to start the application.
4. Run _make reset_db_ to setup/reset the DB.

The application is accessible at http://localhost.
Adminer is accessible at http://localhost:8080.

    - Server: mysql
    - Login: root
    - Password: root

## Models

Ollama allows using multiple models. To use a model, you need to create an entry for it in the database.
And, obviously, pull the target model into Ollama.
For instance, from your Ollama container, if you want to use the llama3.1:8b model:
```
curl localhost/api/pull -d '{"name":"llama3.1:8b"}
```
