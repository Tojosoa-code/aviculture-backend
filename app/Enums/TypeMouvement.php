<?php

namespace App\Enums;

enum TypeMouvement: string
{
  case StockInitial = 'stock_initial';
  case Entree = 'entree';
  case Sortie = 'sortie';
  case Consommation = 'consommation';

  public function signe(): int
  {
    return match ($this) {
      self::StockInitial, self::Entree => 1,
      self::Sortie, self::Consommation => -1,
    };
  }
}
