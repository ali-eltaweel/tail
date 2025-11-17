# Tail

- [Tail](#tail)
  - [Installation](#installation)
  - [Usage](#usage)
    - [Starting line](#starting-line)
    - [N lines from the end](#n-lines-from-the-end)
    - [Following new lines](#following-new-lines)
      - [Sleep duration](#sleep-duration)
      - [Follow timeout](#follow-timeout)
      - [Follow until a process dies](#follow-until-a-process-dies)

***

## Installation

Install *tail* via Composer:

```bash
composer require ali-eltaweel/tail
```

## Usage

```php
$tail = new Files\Tail();

foreach ($tail->tail('path/to/file.txt') as $line) {

  echo $line;
}
```

The previous loop will iterate over all lines in the specified file.

### Starting line

```php
foreach ($tail->tail('path/to/file.txt', startLine: 3) as $line) {

  echo $line;
}
```

>note: You can either specify $startLine or $line not both.

### N lines from the end

```php
foreach ($tail->tail('path/to/file.txt', lines: 5) as $line) {

  echo $line;
}
```

>note: You can either specify $startLine or $line not both.

### Following new lines

```php
foreach ($tail->tail('path/to/file.txt', follow: true) as $line) {

  echo $line;
}
```

#### Sleep duration

```php
foreach ($tail->tail('path/to/file.txt', follow: true, sleepMicros: 1_000_000) as $line) {

  echo $line;
}
```

#### Follow timeout

```php
foreach ($tail->tail('path/to/file.txt', follow: true, timeoutMicros: 60_000_000) as $line) {

  echo $line;
}
```

#### Follow until a process dies

```php
foreach ($tail->tail('path/to/file.txt', follow: true, pid: 123) as $line) {

  echo $line;
}
```
