CREATE TABLE bugs_new (
    id INTEGER PRIMARY KEY,
    project_id INTEGER NOT NULL REFERENCES projects(id),
    reporter_id INTEGER NOT NULL REFERENCES users(id),
    assignee_id INTEGER REFERENCES users(id),
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    steps TEXT NOT NULL DEFAULT '',
    expected_result TEXT NOT NULL DEFAULT '',
    actual_result TEXT NOT NULL DEFAULT '',
    priority TEXT NOT NULL CHECK (priority IN ('low', 'medium', 'high', 'critical')),
    status TEXT NOT NULL DEFAULT 'New' CHECK (status IN ('New', 'Review', 'Confirmed', 'Rejected', 'In Progress', 'Fixed', 'Closed')),
    attachments TEXT NOT NULL DEFAULT '[]',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO bugs_new (id, project_id, reporter_id, assignee_id, title, description, steps,
    expected_result, actual_result, priority, status, attachments, created_at)
SELECT id, project_id, reporter_id, assignee_id, title, description, steps,
    expected_result, actual_result, priority,
    CASE status WHEN 'Assigned' THEN 'Confirmed' WHEN 'Reopened' THEN 'In Progress' ELSE status END,
    attachments, created_at FROM bugs;
DROP TABLE bugs;
ALTER TABLE bugs_new RENAME TO bugs;
CREATE INDEX idx_bugs_project_status ON bugs(project_id, status);
CREATE INDEX idx_bugs_assignee ON bugs(assignee_id);
CREATE TABLE bug_history (
    id INTEGER PRIMARY KEY,
    bug_id INTEGER NOT NULL REFERENCES bugs(id),
    actor_id INTEGER NOT NULL REFERENCES users(id),
    old_status TEXT NOT NULL,
    new_status TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_status_history_bug ON bug_history(bug_id);
INSERT INTO bug_history (bug_id,actor_id,old_status,new_status,created_at)
SELECT bug_id,actor_id,old_value,new_value,created_at FROM bughistory
WHERE field='status' AND old_value IS NOT NULL AND new_value IS NOT NULL;
