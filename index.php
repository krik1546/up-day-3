<?php

class Task {
    public $id;
    public $title;
    public $done = false;
    public $priority = "обычный";
    public $createdAt;

    public function __construct($id, $title, $priority = "обычный", $createdAt = null) {
        $this->id = $id;
        $this->title = $title;
        $this->priority = $priority;
        $this->createdAt = $createdAt ?? date("d.m.Y H:i");
    }

    public function toggle() {
        $this->done = !$this->done;
    }

    public function toArray() {
        return [
            "id" => $this->id,
            "title" => $this->title,
            "done" => $this->done,
            "priority" => $this->priority,
            "createdAt" => $this->createdAt
        ];
    }

    public static function fromArray($a) {
        $task = new Task(
            $a["id"],
            $a["title"],
            $a["priority"] ?? "обычный",
            $a["createdAt"] ?? date("d.m.Y H:i")
        );
        $task->done = $a["done"];
        return $task;
    }
}

class TaskList {
    private $tasks = [];
    private $file = "tasks.json";

    public function add(Task $t) {
        $this->tasks[] = $t;
    }

    public function all() {
        return $this->tasks;
    }

    public function nextId() {
        $max = 0;
        foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    public function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id === $id) return $t;
        }
        return null;
    }

    public function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id !== $id
        ));
    }

    public function countDone() {
        $doneCount = 0;
        foreach ($this->tasks as $t) {
            if ($t->done) $doneCount++;
        }
        return $doneCount;
    }

    public function filter($mode) {
        $result = [];
        foreach ($this->tasks as $t) {
            if ($mode === "active" && !$t->done) {
                $result[] = $t;
            } elseif ($mode === "done" && $t->done) {
                $result[] = $t;
            } elseif ($mode === "all") {
                $result[] = $t;
            }
        }

        usort($result, function($a, $b) {
            if ($a->done !== $b->done) {
                return $a->done ? 1 : -1;
            }
            if (!$a->done && !$b->done) {
                if ($a->priority !== $b->priority) {
                    return ($a->priority === "важный") ? -1 : 1;
                }
            }
            return 0;
        });

        return $result;
    }

    public function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }
}

$list = new TaskList();
$list->load();

if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $priority = $_POST["priority"] ?? "обычный";
    $list->add(new Task($list->nextId(), trim($_POST["title"]), $priority));
    $list->save();
    header("Location: index.php");
    exit;
}

if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: index.php");
    exit;
}

if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: index.php");
    exit;
}

$mode = $_GET["filter"] ?? "all";
if (!in_array($mode, ["all", "active", "done"])) {
    $mode = "all";
}

$filteredTasks = $list->filter($mode);
$totalCount = count($list->all());
$doneCount = $list->countDone();
$leftCount = $totalCount - $doneCount;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой список задач</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 20px auto; }
        .done { text-decoration: line-through; color: #888; }
        li { margin: 8px 0; }
        a { color: #047857; text-decoration: none; margin-left: 6px; }
        .date { color: #888; font-size: 12px; }
        .filters { margin: 12px 0; }
        .filters a { margin-left: 0; margin-right: 10px; }
    </style>
</head>
<body>
    <h1>Мой список задач</h1>
    <p>Всего задач: <?= $totalCount ?>, выполнено: <?= $doneCount ?>, осталось: <?= $leftCount ?></p>

    <div class="filters">
        <a href="?filter=all">Все</a>
        <a href="?filter=active">Активные</a>
        <a href="?filter=done">Выполненные</a>
    </div>

    <form method="post">
        <input type="text" name="title" placeholder="Новая задача...">
        <select name="priority">
            <option value="обычный">Обычный</option>
            <option value="важный">Важный</option>
        </select>
        <button type="submit">Добавить</button>
    </form>

    <ul>
    <?php foreach ($filteredTasks as $t): ?>
        <li class="<?= $t->done ? "done" : "" ?>">
            <?php if ($t->priority === "важный"): ?>🔥  <?php endif; ?>
            <?= htmlspecialchars($t->title) ?>
            <a href="?toggle=<?= $t->id ?>">✓</a>
            <a href="?delete=<?= $t->id ?>">✕</a>
            <div class="date"><?= htmlspecialchars($t->createdAt) ?></div>
        </li>
    <?php endforeach; ?>
    </ul>

    <?php if (count($filteredTasks) === 0): ?>
        <p>Пока задач нет. Добавьте первую</p>
    <?php endif; ?>
</body>
</html>