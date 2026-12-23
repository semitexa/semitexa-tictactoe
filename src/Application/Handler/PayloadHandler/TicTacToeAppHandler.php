<?php

declare(strict_types=1);

namespace Semitexa\TicTacToe\Application\Handler\PayloadHandler;

use Semitexa\Core\Attribute\AsPayloadHandler;
use Semitexa\Core\Contract\TypedHandlerInterface;
use Semitexa\Core\Http\CspNonce;
use Semitexa\Core\Http\Response\ResourceResponse;
use Semitexa\Os\Application\Service\OsAppHead;
use Semitexa\Ssr\Application\Service\Asset\AssetManager;
use Semitexa\TicTacToe\Application\Payload\Request\TicTacToeAppPayload;

/**
 * Renders the tic-tac-toe board, a page the OS shows in a window. You are X;
 * each of the assistant's (O) moves posts the board to `/os/app/tictactoe/move`,
 * which runs a real LLM completion. The colours, the type and the buttons are the
 * OS's own ({@see OsAppHead}).
 *
 * Her name is not baked in: it can be changed while the window is open, so the
 * page asks /os/preferences for it. Rename her and the game follows.
 */
#[AsPayloadHandler(payload: TicTacToeAppPayload::class, resource: ResourceResponse::class)]
final class TicTacToeAppHandler implements TypedHandlerInterface
{
    public function handle(TicTacToeAppPayload $payload, ResourceResponse $resource): ResourceResponse
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tic-tac-toe · Solomiia</title>
__APP_HEAD__
<style>
  /* The two sides, each as light or as dark as an app's tint is in this mode. */
  :root { --x: var(--accent); --o: oklch(var(--os-tint-l) .15 300); }
  .os-app { display: grid; place-items: center; }
  .ttt { width: 100%; max-width: 420px; display: flex; flex-direction: column; gap: 18px; }
  .ttt__head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
  .ttt__head small { color: var(--os-text-mute); font-size: 14px; }
  .ttt__status { min-height: 22px; font-size: 15px; color: var(--os-text-3); display: flex; align-items: center; gap: 8px; }
  .ttt__status.win { color: var(--os-ok); font-weight: 600; }
  .ttt__status.lose { color: var(--os-danger); font-weight: 600; }
  .ttt__status.draw { color: var(--os-text); font-weight: 600; }
  .ttt__say { color: var(--accent); }
  .ttt__grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
  .os-app .ttt__cell {
    aspect-ratio: 1 / 1; height: auto; padding: 0; border: 1px solid var(--os-hairline); border-radius: 16px;
    background: var(--os-card); color: var(--os-text); font-size: 48px; font-weight: 700;
    display: flex; align-items: center; justify-content: center; cursor: pointer;
    transition: background .12s, transform .06s, box-shadow .12s; user-select: none;
  }
  .os-app .ttt__cell:hover:not(.filled):not(:disabled) { background: rgba(var(--accent-rgb), .16); }
  .os-app .ttt__cell:active:not(.filled) { transform: scale(.97); }
  .os-app button.ttt__cell:disabled { opacity: 1; }
  .os-app .ttt__cell.filled { cursor: default; }
  .os-app .ttt__cell.x { color: var(--x); }
  .os-app .ttt__cell.o { color: var(--o); }
  .os-app .ttt__cell.win { box-shadow: inset 0 0 0 2px var(--accent); background: rgba(var(--accent-rgb), .16); }
  .ttt__grid.thinking .ttt__cell:not(.filled) { cursor: progress; }
  .ttt__foot { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
  #new { flex: none; }
  .ttt__hint { font-size: 13px; color: var(--os-text-mute); }
  .dots { display: inline-flex; gap: 3px; }
  .dots i { width: 5px; height: 5px; border-radius: 50%; background: var(--accent); opacity: .35; animation: b 1s infinite; }
  .dots i:nth-child(2) { animation-delay: .15s; }
  .dots i:nth-child(3) { animation-delay: .3s; }
  @keyframes b { 0%,100%{opacity:.25;transform:translateY(0)} 50%{opacity:1;transform:translateY(-2px)} }
</style>
</head>
<body class="os-app">
  <div class="ttt">
    <div class="ttt__head">
      <h1>Tic-tac-toe</h1><small>you vs <span data-aname>Solomiia</span></small>
    </div>
    <div class="ttt__status" id="status">Your move — you are <b style="color:var(--x);margin:0 3px">X</b></div>
    <div class="ttt__grid" id="grid"></div>
    <div class="ttt__foot">
      <button id="new">New game</button>
      <span class="ttt__hint"><span data-aname>Solomiia</span> (O) thinks with the model — a move can take a moment.</span>
    </div>
  </div>
<script src="__TICTACTOE_APP_JS__"></script>
</body></html>
HTML;

        // The page's scripts are static assets (fingerprinted, cached immutable);
        // nothing executable is left inline.
        $html = strtr($html, [
            '__APP_HEAD__' => OsAppHead::html(),
            '__TICTACTOE_APP_JS__' => AssetManager::getUrl('js/tictactoe-app.js', 'tictactoe'),
        ]);

        return $resource
            ->setContent(CspNonce::stamp($html))
            ->setHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
