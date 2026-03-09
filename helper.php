<?php
function imgBase64(string $path): ?string {
    return file_exists($path)
        ? 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path))
        : null;
}
