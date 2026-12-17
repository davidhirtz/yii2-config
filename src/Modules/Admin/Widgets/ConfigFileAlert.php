<?php

declare(strict_types=1);

namespace Hirtz\Config\Modules\Admin\Widgets;

use Hirtz\Config\Modules\Admin\Models\Config;
use Hirtz\Skeleton\Html\Traits\TagContentTrait;
use Hirtz\Skeleton\Widgets\Alert;
use Hirtz\Skeleton\Widgets\Traits\ContainerTrait;
use Hirtz\Skeleton\Widgets\Traits\IconTrait;
use Hirtz\Skeleton\Widgets\Widget;
use Override;
use Stringable;

class ConfigFileAlert extends Widget
{
    use ContainerTrait;
    use IconTrait;
    use TagContentTrait;

    protected ?Config $config = null;

    public function config(?Config $config): static
    {
        $this->config = $config;
        return $this;
    }

    #[Override]
    protected function configure(): void
    {
        // A failed save already says so in the form's errors
        if ($this->config
            && !$this->content
            && !$this->config->hasErrors('configFile')
            && !$this->config->isConfigFileWritable()) {
            $this->addText($this->config->getConfigFileWriteError());
        }

        $this->icon ??= 'exclamation-triangle';

        parent::configure();
    }

    #[Override]
    protected function renderContent(): string|Stringable
    {
        return Alert::make()
            ->attributes($this->attributes)
            ->content(...$this->content)
            ->danger()
            ->icon($this->icon);
    }

    #[Override]
    public function isVisible(): bool
    {
        return $this->content !== [] && parent::isVisible();
    }
}
