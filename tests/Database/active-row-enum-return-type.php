<?php declare(strict_types=1);

use Nette\Database\Table\ActiveRow;
use function PHPStan\Testing\assertType;


enum EnumStatus: string
{
	case Draft = 'draft';
	case Published = 'published';


	public function getLabel(): string
	{
		return $this->name;
	}
}


enum EnumColor: string
{
	case Red = 'red';
}


class EnumArticleRow extends ActiveRow
{
	/** Non-nullable property -> the column is NOT NULL. */
	public EnumStatus $status { get => $this->enum(EnumStatus::class, 'status'); }
	public BackedEnum $general { get => $this->enum(EnumStatus::class, 'status'); }

	/** Nullable column with a default. */
	public EnumStatus $statusOrDraft { get => $this->enum(EnumStatus::class, 'status') ?? EnumStatus::Draft; }

	public EnumStatus $assigned {
		get {
			$status = $this->enum(EnumStatus::class, 'status');
			assertType('(EnumStatus|null)', $status);
			return $status;
		}
	}

	public ?EnumStatus $nullable {
		get {
			$status = $this->enum(EnumStatus::class, 'status');
			assertType('EnumStatus|null', $status);
			return $status;
		}
	}

	/** Property of another type says nothing about the column. */
	public string $label { get => $this->enum(EnumStatus::class, 'status')->getLabel(); }
	public EnumColor $color { get => $this->enum(EnumStatus::class, 'status'); }


	public function getStatus(): EnumStatus
	{
		$status = $this->enum(EnumStatus::class, 'status');
		assertType('EnumStatus|null', $status);
		return $status ?? EnumStatus::Draft;
	}
}
