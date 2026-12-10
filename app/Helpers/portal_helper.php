<?php

function portal_icon(string $name, int $size = 18): string
{
    return '<svg class="icon" width="' . $size . '" height="' . $size
        . '" aria-hidden="true"><use href="#icon-' . esc($name, 'attr') . '"/></svg>';
}
