<?php

interface Renderable {
    public function render();
}

abstract class MediaItem {
    public $title;
    public $year;
    public $isBorrowed = false;

    public function __construct($title, $year, $isBorrowed = false) {
        $this->title = $title;
        $this->year = (int)$year;
        $this->isBorrowed = (bool)$isBorrowed;
    }

    abstract public function getType();

    public function matches($query) {
        return $query === ""
            || mb_stripos($this->title, $query) !== false;
    }

    public function getAge() {
        return (int)date("Y") - $this->year;
    }

    public function toggleBorrow() {
        $this->isBorrowed = !$this->isBorrowed;
    }
}

class Book extends MediaItem implements Renderable {
    public $author;

    public function __construct($title, $year, $author, $isBorrowed = false) {
        parent::__construct($title, $year, $isBorrowed);
        $this->author = $author;
    }

    public function getType() {
        return "Книга";
    }

    public function matches($query) {
        return parent::matches($query)
            || mb_stripos($this->author, $query) !== false;
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        $style = $this->isBorrowed ? " style='background:#f0f0f0; color:#666;'" : "";
        $status = $this->isBorrowed ? " <b>(на руках)</b>" : "";
        return "<div class='card-item'{$style}><b>📖  {$t}</b> ({$this->year}){$status}<br>"
            . "{$this->getType()} • {$a} • "
            . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

class Magazine extends MediaItem implements Renderable {
    public $number;

    public function __construct($title, $year, $number, $isBorrowed = false) {
        parent::__construct($title, $year, $isBorrowed);
        $this->number = (int)$number;
    }

    public function getType() {
        return "Журнал";
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $style = $this->isBorrowed ? " style='background:#f0f0f0; color:#666;'" : "";
        $status = $this->isBorrowed ? " <b>(на руках)</b>" : "";
        return "<div class='card-item'{$style}><b>📰  {$t}</b> ({$this->year}){$status}<br>"
            . "{$this->getType()} • №{$this->number} • "
            . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

class Dvd extends MediaItem implements Renderable {
    public $duration;

    public function __construct($title, $year, $duration, $isBorrowed = false) {
        parent::__construct($title, $year, $isBorrowed);
        $this->duration = (int)$duration;
    }

    public function getType() {
        return "DVD";
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $style = $this->isBorrowed ? " style='background:#f0f0f0; color:#666;'" : "";
        $status = $this->isBorrowed ? " <b>(на руках)</b>" : "";
        return "<div class='card-item'{$style}><b>🎬  {$t}</b> ({$this->year}){$status}<br>"
            . "{$this->getType()} • {$this->duration} мин. • "
            . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

class Library {
    private $items = [];
    private $file = "library.json";

    public function add(MediaItem $item) {
        $this->items[] = $item;
    }

    public function all() {
        return $this->items;
    }

    public function toggleBorrowByIndex($index) {
        if (isset($this->items[$index])) {
            $this->items[$index]->toggleBorrow();
        }
    }

    public function sortByYear() {
        usort($this->items, function($a, $b) {
            return $a->year <=> $b->year;
        });
    }

    public function stats() {
        $result = [
            "books" => 0,
            "magazines" => 0,
            "dvds" => 0
        ];
        foreach ($this->items as $item) {
            if ($item instanceof Book) {
$result["books"]++;
            } elseif ($item instanceof Magazine) {
                $result["magazines"]++;
            } elseif ($item instanceof Dvd) {
                $result["dvds"]++;
            }
        }
        return $result;
    }

    public function search($query) {
        $result = [];
        foreach ($this->items as $index => $item) {
            if ($item->matches(trim($query))) {
                $result[$index] = $item;
            }
        }
        return $result;
    }

    public function count() {
        return count($this->items);
    }

    public function save() {
        $data = [];
        foreach ($this->items as $item) {
            $data[] = $this->itemToArray($item);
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
            $borrowed = $a["isBorrowed"] ?? false;
            if ($a["type"] === "book") {
                $this->items[] = new Book($a["title"], $a["year"], $a["author"], $borrowed);
            } elseif ($a["type"] === "magazine") {
                $this->items[] = new Magazine($a["title"], $a["year"], $a["number"], $borrowed);
            } elseif ($a["type"] === "dvd") {
                $this->items[] = new Dvd($a["title"], $a["year"], $a["duration"], $borrowed);
            }
        }
    }

    private function itemToArray(MediaItem $item) {
        if ($item instanceof Book) {
            return [
                "type" => "book",
                "title" => $item->title,
                "year" => $item->year,
                "author" => $item->author,
                "isBorrowed" => $item->isBorrowed
            ];
        }
        if ($item instanceof Magazine) {
            return [
                "type" => "magazine",
                "title" => $item->title,
                "year" => $item->year,
                "number" => $item->number,
                "isBorrowed" => $item->isBorrowed
            ];
        }
        return [
            "type" => "dvd",
            "title" => $item->title,
            "year" => $item->year,
            "duration" => $item->duration,
            "isBorrowed" => $item->isBorrowed
        ];
    }
}

$lib = new Library();
$lib->load();

if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } elseif ($_POST["kind"] === "magazine") {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        } elseif ($_POST["kind"] === "dvd") {
            $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
        }
        $lib->save();
        header("Location: index.php");
        exit;
    }
}

if (isset($_GET["borrow"])) {
    $lib->toggleBorrowByIndex((int)$_GET["borrow"]);
    $lib->save();
    header("Location: index.php");
    exit;
}

if (isset($_GET["sort"]) && $_GET["sort"] === "year") {
    $lib->sortByYear();
}

$query = $_GET["q"] ?? "";
$found = $lib->search($query);
$stats = $lib->stats();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Библиотека</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
        .card-item { border: 1px solid #ccc; border-radius: 8px; padding: 10px 14px; margin: 8px 0; }
        form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
        .borrow-link { display: inline-block; margin-top: 6px; color: #047857; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
<h1>Электронная библиотека</h1>
    <p>Книг: <?= $stats["books"] ?>, журналов: <?= $stats["magazines"] ?>, DVD: <?= $stats["dvds"] ?></p>

    <form method="get">
        <input type="text" name="q" placeholder="Поиск по названию или автору..." value="<?= htmlspecialchars($query) ?>">
        <button type="submit">Найти</button>
        <a href="?sort=year" style="margin-left: 12px;">Сортировать по году</a>
    </form>

    <form method="post">
        <b>Добавить издание:</b><br>
        <select name="kind">
            <option value="book">Книга</option>
            <option value="magazine">Журнал</option>
            <option value="dvd">DVD</option>
        </select>
        <input type="text" name="title" placeholder="Название" required>
        <input type="number" name="year" placeholder="Год" required>
        <input type="text" name="author" placeholder="Автор (для книги)">
        <input type="number" name="number" placeholder="Номер (для журнала)">
        <input type="number" name="duration" placeholder="Длительность, мин (для DVD)">
        <button type="submit">Добавить</button>
    </form>

    <p>Найдено изданий: <b><?= count($found) ?></b> (всего в библиотеке: <?= $lib->count() ?>)</p>

    <?php foreach ($found as $index => $item): ?>
        <div>
            <?= $item->render() ?>
            <a class="borrow-link" href="?borrow=<?= $index ?>">
                <?= $item->isBorrowed ? "Вернуть" : "Выдать" ?>
            </a>
        </div>
    <?php endforeach; ?>
</body>
</html>