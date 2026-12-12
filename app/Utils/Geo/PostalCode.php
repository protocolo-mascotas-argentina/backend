<?php

namespace App\Utils\Geo;

class PostalCode
{
    /**
     * @var int
     */
    protected $number;

    /**
     * @var string
     */
    protected $prefix;

    /**
     * @var string
     */
    protected $raw;

    public function __construct($prefix, $number)
    {
        $this->prefix = $prefix;

        $this->number = $number;
    }

    public static function parse(string $raw)
    {
        $pattern = "^(?P<prefix>[BC])?(?P<number>\d{4})$";
        preg_match("/{$pattern}/", $raw, $matches);

        $prefix = '';
        $number = '';

        if ($matches['number']) {
            $number = $matches['number'];
        }

        if ($matches['prefix']) {
            $prefix = $matches['prefix'];
        }

        return new self($prefix, $number);
    }

    public function toStandardString()
    {
        if ($this->prefix == '') {
            $this->prefix = $this->getPrefix();
        }

        return $this->prefix.$this->number;
    }

    public function toCityOrProvinceString()
    {
        if ($this->prefix) {
            return ($this->prefix == 'C') ? 'CABA' : 'Provincia de Buenos Aires';
        }
    }

    public function getPrefix()
    {
        return ($this->number >= 1000 && $this->number <= 1499) ? 'C' : 'B';
    }

    public function getNumber()
    {
        return $this->number;
    }
}
