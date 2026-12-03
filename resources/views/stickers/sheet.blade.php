<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>3D Café Stickers</title>
<style>
  @page { size: 60mm 40mm; margin: 0; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #fff; color: #000; font-family: Arial, Helvetica, sans-serif; }
  .sticker {
    width: 60mm; height: 40mm; padding: 2.2mm 2.6mm;
    display: flex; flex-direction: column; justify-content: space-between;
    page-break-after: always; overflow: hidden;
    border: 0.3mm solid #000; border-radius: 2mm;
  }
  .sticker:last-child { page-break-after: auto; }
  .top { display: flex; justify-content: space-between; align-items: baseline; font-size: 2.6mm; font-weight: 700; letter-spacing: 0.3mm; }
  .top .orderno { font-weight: 700; }
  .prod { font-size: 6mm; font-weight: 900; line-height: 1.02; letter-spacing: -0.1mm; text-transform: uppercase; word-break: break-word; }
  .size { font-size: 3mm; line-height: 1.15; }
  .size-tag { font-weight: 700; }
  .addons { font-weight: 400; }
  .custom { font-size: 2.7mm; line-height: 1.2; color: #111; }
  .bottom { display: flex; justify-content: space-between; align-items: flex-end; font-size: 2.3mm; }
  .bottom .tag { font-weight: 700; letter-spacing: 0.2mm; text-align: right; }
  @media screen {
    body { background: #eee; padding: 5mm; display: flex; flex-direction: column; gap: 3mm; align-items: center; }
  }
</style>
</head>
<body>
@foreach($stickers as $s)
  @include('stickers.item', ['item' => $s['item'], 'order' => $s['order']])
@endforeach
</body>
</html>
