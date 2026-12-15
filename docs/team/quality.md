# 品質・公開部

リポジトリ直下で環境の起動手順に従い、次の検査を行う。失敗時は対象URL、画面幅、再現手順、期待値と実測値を返す。

```bash
python3 -B .github/scripts/test-database-readiness.py
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
# サーバーが未起動なら別シェルで php -S 127.0.0.1:8080 -t public
node .github/scripts/browser-smoke.mjs
node .github/scripts/condition-journey.mjs
```

公開前に [チェックリスト](../LAUNCH_CHECKLIST.md)、CI、Lighthouse、写真の許諾、広告表示、秘密情報の混入を確認する。未実施の検査は明記する。

本番公開の依頼がある場合に限り、[公開手順](../DEPLOY.md) と中央リポジトリ rss7-ai-works の deploy-eging.yml を確認する。対象コミットと実行結果を記録し、本番の条件選択、比較、商品詳細、出典リンクを実際に確認してから公開完了とする。異常時は追加公開を止め、影響範囲と復旧案を本部へ返す。
