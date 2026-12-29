<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;

final class AfterCommitConnection extends Connection
{
    /** @var array<int, list<\Closure(): void>> */
    private array $pending = [];

    public function afterCommit(\Closure $dispatch): void
    {
        if (!$this->isTransactionActive()) {
            $dispatch();

            return;
        }

        $this->pending[$this->getTransactionNestingLevel()][] = $dispatch;
    }

    public function commit(): void
    {
        $level = $this->getTransactionNestingLevel();
        $pending = $this->pending[$level] ?? [];
        unset($this->pending[$level]);

        parent::commit();

        foreach ($pending as $dispatch) {
            if ($level > 1) {
                $this->pending[$level - 1][] = $dispatch;

                continue;
            }

            try {
                $dispatch();
            } catch (\Throwable $throwable) {
                // DBAL and the ORM must see the successful commit even if a listener fails.
                \error_log(\sprintf('After-commit listener failed (%s): %s', $throwable::class, $throwable->getMessage()));
            }
        }
    }

    public function rollBack(): void
    {
        unset($this->pending[$this->getTransactionNestingLevel()]);
        parent::rollBack();
    }

    public function close(): void
    {
        $this->pending = [];
        parent::close();
    }
}
