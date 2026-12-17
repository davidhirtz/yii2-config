<?php

declare(strict_types=1);

namespace Hirtz\Config\Modules\Admin\Widgets;

use Hirtz\Config\Modules\Admin\Models\Config;
use Hirtz\Skeleton\Html\Div;
use Hirtz\Skeleton\Html\Pre;
use Hirtz\Skeleton\Html\Traits\TagContentTrait;
use Hirtz\Skeleton\Models\User;
use Hirtz\Skeleton\Web\User as WebUser;
use Hirtz\Skeleton\Widgets\Alert;
use Hirtz\Skeleton\Widgets\Traits\ContainerTrait;
use Hirtz\Skeleton\Widgets\Traits\IconTrait;
use Hirtz\Skeleton\Widgets\Widget;
use Override;
use Stringable;
use Yii;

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
        if ($this->config && !$this->content && !$this->config->isConfigFileWritable()) {
            // A failed save already names the file in the form's errors
            if (!$this->config->hasErrors('configFile')) {
                $this->addContent(Div::make()
                    ->text($this->config->getConfigFileWriteError()));
            }

            if (WebUser::current()?->can(User::AUTH_ROLE_ADMIN) ?? false) {
                $this->addContent(Div::make()
                    ->text(Yii::t('config', 'CONFIG_FILE_WRITE_HINT')));

                $this->addContent(Pre::make()
                    ->text(implode("\n", $this->getCommands())));
            }
        }

        $this->icon ??= 'exclamation-triangle';

        parent::configure();
    }

    /**
     * A writable file is enough (it is then written in place), so the file is named when it exists.
     *
     * @return list<string>
     */
    protected function getCommands(): array
    {
        $file = (string)Yii::getAlias(Config::getModule()->configFile);
        $path = is_file($file) ? $file : dirname($file);
        $user = $this->getWebServerUser();

        return array_values(array_filter([
            $user ? 'sudo chown ' . $this->quote($user) . ' ' . $this->quote($path) : null,
            'chmod ' . (is_file($file) ? '666' : '777') . ' ' . $this->quote($path),
        ]));
    }

    protected function getWebServerUser(): ?string
    {
        if (!function_exists('posix_geteuid') || !function_exists('posix_getpwuid')) {
            return null;
        }

        $user = posix_getpwuid(posix_geteuid());
        return $user ? $user['name'] : null;
    }

    /**
     * Not `escapeshellarg()`, which drops non-ASCII characters under a C locale.
     */
    private function quote(string $argument): string
    {
        return preg_match('#^[\w./-]+$#u', $argument) ? $argument : "'" . str_replace("'", "'\\''", $argument) . "'";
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
