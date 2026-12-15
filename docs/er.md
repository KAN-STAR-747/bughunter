# Логическая ER-диаграмма

```mermaid
erDiagram
    USERS ||--o{ BUGS : reports
    USERS o|--o{ BUGS : assigned
    PROJECTS ||--o{ BUGS : contains
    BUGS ||--o{ COMMENTS : has
    USERS ||--o{ COMMENTS : writes
    BUGS ||--o{ BUGHISTORY : records
    USERS ||--o{ BUGHISTORY : changes
    USERS {
        int id PK
        string email UK
        string name
        string password_hash
        string role
    }
    PROJECTS {
        int id PK
        string name
        string description
    }
    BUGS {
        int id PK
        int project_id FK
        int reporter_id FK
        int assignee_id FK
        string title
        string description
        string steps
        string priority
        string status
    }
    COMMENTS {
        int id PK
        int bug_id FK
        int author_id FK
        string body
        datetime created_at
    }
    BUGHISTORY {
        int id PK
        int bug_id FK
        int actor_id FK
        string field
        string old_value
        string new_value
        datetime created_at
    }
```

PK обозначает первичный ключ, FK — внешний ключ, UK — уникальный ключ. У проекта может быть много дефектов. У дефекта может быть много комментариев и записей истории. Исполнитель до назначения может отсутствовать.

Для пяти сущностей вложения представлены метаданными JSON в поле `bugs.attachments`. Файлы хранятся отдельно. В рабочей системе потребуется хранение файлов и проверка доступа к ним.
