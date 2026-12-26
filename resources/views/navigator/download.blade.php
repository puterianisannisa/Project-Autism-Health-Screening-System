<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Family observation summary</title>
<style>{!! file_get_contents(public_path('navigator-assets/style.css')) !!}body{max-width:920px;margin:auto;padding:16px}</style>
</head><body>
<strong>Smart Navigator · {{ $child->child_name }} · {{ $child->ageLabel() }}</strong>
@include('navigator.summary',['offline'=>true])
</body></html>
