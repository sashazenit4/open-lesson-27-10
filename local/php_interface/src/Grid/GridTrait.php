<?php
namespace Otus\Grid;

trait GridTrait
{
    protected function adaptButtons(array $buttons, GridTemplateEnum $template): array
    {
        $newButtons = [];
        if ($template === GridTemplateEnum::Toolbar) {
            foreach ($buttons as $button) {
                $newButtons[] = [
                    'text' => $button['TITLE'],
                    'link' => $button['LINK'],
                    'onclick' => $button['ONCLICK'],
                    'color' => $button['COLOR'],
                ];
            }
        }

        return !empty($newButtons) ? $newButtons : $buttons;
    }
}
