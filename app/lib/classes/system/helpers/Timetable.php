<?php
/**
 * Reads when a task is due, written in words or as the five fields of cron
 */
class Timetable
{
    private const DAYS = ["sundays" => 0, "mondays" => 1, "tuesdays" => 2, "wednesdays" => 3, "thursdays" => 4, "fridays" => 5, "saturdays" => 6];
    private $fields, $anyDate, $anyDay;

    public function __construct($when){
        $cron = is_string($when) ? self::cron(strtolower(trim(preg_replace('/\s+/', " ", $when)))) : null;
        if ($cron === null) throw new InvalidArgumentException("The time '".(is_string($when) ? $when : gettype($when))."' is not understood. Write it as every 5 minutes, hourly at 15, daily at 03:00, mondays at 08:00, monthly on 1 at 04:00, or as five fields for cron");

        $parts  = explode(" ", $cron);
        $ranges = [[0, 59], [0, 23], [1, 31], [1, 12], [0, 7]];
        foreach ($parts as $n => $part) $this->fields[] = self::values($part, $ranges[$n][0], $ranges[$n][1], $when);
        if (isset($this->fields[4][7])) $this->fields[4][0] = true; //7 is Sunday too
        $this->anyDate = $parts[2][0] === "*";
        $this->anyDay  = $parts[4][0] === "*";
    }
    public function isDue($time){
        [$minute, $hour, $date, $month, $day] = array_map("intval", explode(" ", date("i G j n w", $time)));
        return isset($this->fields[0][$minute], $this->fields[1][$hour]) && $this->isDay($date, $month, $day);
    }
    public function next($after){
        //@return int|null the first time after this one, null when there is none in the next 8 years, such as 30 February
        $minute = intdiv($after, 60) * 60 + 60;
        $end    = $after + 8 * 366 * 86400;
        while ($minute < $end) {
            [$i, $hour, $date, $month, $day, $year] = array_map("intval", explode(" ", date("i G j n w Y", $minute)));
            if (!$this->isDay($date, $month, $day)) $next = mktime(0, 0, 0, $month, $date + 1, $year);
            else if (!isset($this->fields[1][$hour])) $next = $minute + (60 - $i) * 60;
            else if (!isset($this->fields[0][$i])) $next = $minute + 60;
            else return $minute;
            $minute = max($next, $minute + 60);
        }
        return null;
    }
    private function isDay($date, $month, $day){
        if (!isset($this->fields[3][$month])) return false;
        $byDate = isset($this->fields[2][$date]);
        $byDay  = isset($this->fields[4][$day]);
        return $this->anyDate || $this->anyDay ? $byDate && $byDay : $byDate || $byDay; //as cron does: with both given, one is enough
    }
    private static function cron($when){ //words to the five fields
        $at = '(?: at (?<hour>[01]?\d|2[0-3]):(?<minute>[0-5]\d))';
        if (preg_match('/^[\d*][\d*,\/-]*( [\d*][\d*,\/-]*){4}$/D', $when)) return $when;
        if ($when === "every minute") return "* * * * *";
        if (preg_match('/^every (\d+) minutes$/D', $when, $found)) return $found[1] > 0 && 60 % $found[1] == 0 ? "*/{$found[1]} * * * *" : null;
        if (preg_match('/^every (\d+) hours$/D', $when, $found)) return $found[1] > 0 && 24 % $found[1] == 0 ? "0 */{$found[1]} * * *" : null;
        if (preg_match('/^hourly(?: at ([0-5]?\d))?$/D', $when, $found)) return (int) ($found[1] ?? 0)." * * * *";
        if (preg_match("/^(?<days>daily|weekdays|weekends|".implode("|", array_keys(self::DAYS))."){$at}?$/D", $when, $found)){
            $days = ["daily" => "*", "weekdays" => "1-5", "weekends" => "0,6"][$found["days"]] ?? self::DAYS[$found["days"]];
            return (int) ($found["minute"] ?? 0)." ".(int) ($found["hour"] ?? 0)." * * {$days}";
        }
        if (preg_match("/^monthly(?: on (?<date>[1-9]|[12]\d|3[01]))?{$at}?$/D", $when, $found)){
            return (int) ($found["minute"] ?? 0)." ".(int) ($found["hour"] ?? 0)." ".(int) (($found["date"] ?? "") ?: 1)." * *";
        }
        return null;
    }
    private static function values($part, $least, $most, $when){ //the numbers a field stands for, as keys
        $values = [];
        foreach (explode(",", $part) as $piece) {
            $fine = preg_match('~^(?:\*|(\d{1,2})(?:-(\d{1,2}))?)(?:/(\d{1,2}))?$~D', $piece, $found);
            $from = ($found[1] ?? "") === "" ? $least : (int) $found[1];
            $step = (int) ($found[3] ?? 1);
            $to   = ($found[1] ?? "") === "" || (($found[2] ?? "") === "" && isset($found[3])) ? $most : (int) (($found[2] ?? "") === "" ? $from : $found[2]);
            if (!$fine || $from < $least || $to > $most || $from > $to || $step < 1) throw new InvalidArgumentException("The time '{$when}' has '{$piece}', which does not fit there");
            foreach (range($from, $to, min($step, max(1, $to - $from))) as $value) if (($value - $from) % $step == 0) $values[$value] = true;
        }
        return $values;
    }
}
?>