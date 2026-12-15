<?php
// One public comparison data source while the private CMS authentication is being repaired.
// Do not put image URLs or affiliate URLs here until rights and partner URLs are verified.
if(!function_exists('egl_h')){
 function egl_h($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
}
function egl_egis(){return require __DIR__.'/../_comparison_egis.php';}
function egl_scenes(){
 return [
  'shallow'=>['label'=>'浅場・藻場','detail'=>'水深が浅い場所で、ゆっくり落とすタイプを比較。','reason'=>'シャロー／スーパーシャローを中心に、標準タイプを比較基準として加えています。根掛かりや流れの強さによって選択は変わります。','slugs'=>['yamashita-k-super-shallow','yamashita-k-shallow','yamashita-k-basic'],'note'=>'エギ王Kベーシックは浅場向けの推奨ではなく、沈下速度を比較するための基準です。'],
  'standard'=>['label'=>'堤防・中層','detail'=>'標準的な沈下速度の3モデルを比べる。','reason'=>'比較対象の中からノーマル／ベーシック系3モデルを抽出しました。水深・潮の流れで適合性は変わります。','slugs'=>['yamashita-k-basic','shimano-clinch-flashboost','daiwa-amorous-joint'],'note'=>'沈下速度が近くても動きや操作感まで同じとは限りません。'],
  'current'=>['label'=>'深め・潮流','detail'=>'ディープ専用と標準タイプの沈下速度を比較。','reason'=>'深場・潮流向けのディープ専用1モデルを、標準タイプ2モデルと比較します。水深・流速・タックルによって選択は変わります。','slugs'=>['shimano-clinch-deep-flashboost','yamashita-k-basic','shimano-clinch-flashboost'],'note'=>'ディープ専用は速く沈む参考値ですが、どの水深でも底が取れるとは限りません。'],
  'all'=>['label'=>'基本5モデル','detail'=>'5つの定番タイプを重量・沈下速度で比較。','reason'=>'基本5モデルをメーカー公表の重量・沈下速度で横並びにしています。ディープ専用モデルは「深め・潮流」から追加で比較できます。','slugs'=>['yamashita-k-basic','yamashita-k-shallow','yamashita-k-super-shallow','shimano-clinch-flashboost','daiwa-amorous-joint'],'note'=>'数値が大きいほど静水時の目安としてゆっくり沈みます。深場にはディープ専用モデルも検討してください。']
 ];
}
// An editor must verify the physical product, source and local redistribution rights.
function egl_photo_approved(array $model, string $slug): bool {
 if (($model['photo_permission'] ?? false) !== true || ($model['photo_status'] ?? '') !== 'licensed') return false;
 foreach (['photo_rights_source','photo_sku','photo_color','photo_type'] as $field) {
  if (!is_string($model[$field] ?? null) || trim($model[$field]) === '') return false;
 }
 if (($model['size'] ?? '') !== '3.5号' || ($model['photo_size'] ?? '') !== $model['size']
     || $model['photo_type'] !== ($model['type'] ?? '')) return false;
 if (!preg_match('/^[a-z0-9-]+$/D', $slug) || !is_string($model['photo_url'] ?? null)
     || !preg_match('#^/assets/img/products/'.$slug.'\.(webp|jpg|jpeg|png)$#D', $model['photo_url'])) return false;
 $expires = $model['photo_valid_until'] ?? '';
 if ($expires !== 'perpetual') {
  $zone = new DateTimeZone('Asia/Tokyo');
  if (!is_string($expires) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $expires)) return false;
  $date = DateTimeImmutable::createFromFormat('!Y-m-d', $expires, $zone);
  if (!$date || $date->format('Y-m-d') !== $expires || $date < new DateTimeImmutable('today', $zone)) return false;
 }
 return match ($model['photo_license_type'] ?? '') {
  'direct' => true,
  'yahoo-affiliate' => egl_purchase($model) !== '',
  default => false,
 };
}

function egl_photo($model, $slug){
 if (!egl_photo_approved($model, $slug)) return '';
 $root = realpath(__DIR__.'/../assets/img/products');
 $path = realpath(__DIR__.'/..'.$model['photo_url']);
 if (!$root || !$path || $path !== $root.'/'.basename($model['photo_url']) || !is_file($path)) return '';
 $mime = @getimagesize($path)['mime'] ?? '';
 $ext = pathinfo($path, PATHINFO_EXTENSION);
 return $mime === 'image/'.($ext === 'jpg' ? 'jpeg' : $ext) ? $model['photo_url'] : '';
}
function egl_https($url){
 return is_string($url)&&filter_var($url,FILTER_VALIDATE_URL)&&parse_url($url,PHP_URL_SCHEME)==='https'?$url:'';
}
function egl_photo_page($model){
 // Manufacturer page showing the exact model photo; falls back to the spec source.
 return egl_https($model['photo_page']??'')?:$model['source'];
}
function egl_purchase($model){
 $url=$model['affiliate_url']??'';
 if(($model['affiliate_verified']??false)!==true||!filter_var($url,FILTER_VALIDATE_URL))return '';
 return parse_url($url,PHP_URL_SCHEME)==='https'?$url:'';
}
