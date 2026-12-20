<?php
// Loopix Client admin -- online updates / releases.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$allPresent = $upFiles['lpxctl'] && $upFiles['netd_helper'] && $upFiles['msm_dma.ko'];
?>
<?php if (!$allPresent): ?>
<div class="alert warn">
    <?= icon('alert', 18) ?>
    <div class="alert-body">
        <div class="alert-title">Runtime files missing</div>
        <div>One or more runtime artifacts are not sealed in the vault yet. Upload them below (they are encrypted into <code>storage/vault/</code>), or run <code>seal_cli.php</code> / the VPS setup script. Nothing is ever served in plaintext.</div>
    </div>
</div>
<?php endif; ?>

<div class="grid g-2">
    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('upload', 16) ?> Current release</div>
                <div class="card-sub">Read by the loader and by <code>/api/config.php</code>.</div>
            </div>
            <span class="badge ok mono">v<?= h($curVer !== '' ? $curVer : '0') ?></span>
        </div>
        <dl class="kv">
            <div>
                <dt>Loader version</dt>
                <dd><code class="mono"><?= h($curVer !== '' ? $curVer : '0') ?></code> <span class="muted small">(loopix.version)</span></dd>
            </div>
            <div>
                <dt>Supported Free Fire versions</dt>
                <dd>
                    <?php if ($ffVersions): ?>
                    <div class="chips"><?php foreach ($ffVersions as $fv): ?><span class="chip mono"><?= h($fv) ?></span><?php endforeach; ?></div>
                    <?php else: ?><span class="badge warn">Not set</span><?php endif; ?>
                </dd>
            </div>
            <div>
                <dt>Update URL</dt>
                <dd><a class="link" href="<?= h($root) ?>/loopix.version" target="_blank" rel="noopener"><code class="mono"><?= h($root) ?>/loopix.version</code></a></dd>
            </div>
            <div>
                <dt>Manifest JSON</dt>
                <dd><a class="link" href="<?= h($root) ?>/api/manifest.php" target="_blank" rel="noopener"><code class="mono"><?= h($root) ?>/api/manifest.php</code></a></dd>
            </div>
        </dl>
    </div>

    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('server', 16) ?> Runtime files <span class="badge ok">Sealed</span></div>
                <div class="card-sub">Encrypted at rest with AES-256-GCM (<code>storage/vault/*.lpv</code>); delivered only through <code>/api/runtime.php</code> with a license session (or driver client header). Required by the new system: <code>lpxctl</code>, <code>netd_helper</code>, <code>msm_dma.ko</code>. <code>loopixClient.sh</code> is legacy-only and optional; the driver unload helper <code>mdmactl</code> is embedded sealed in the driver APK and is not served here.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>File</th><th>Size</th><th>SHA-256</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($upFiles as $fname => $info): ?>
                <tr>
                    <td><code class="mono"><?= h($fname) ?></code><?php if ($info): ?><div class="muted small"><?= h(fmt_time((int)$info['mtime'])) ?></div><?php endif; ?></td>
                    <?php if ($info): ?>
                    <td class="nowrap"><?= h(fmt_bytes((int)$info['size'])) ?></td>
                    <td>
                        <span class="mono small" title="<?= h($info['sha']) ?>"><?= h(substr($info['sha'], 0, 10)) ?>…</span>
                        <button type="button" class="btn ghost icon sm" data-copy="<?= h($info['sha']) ?>" title="Copy SHA-256" aria-label="Copy SHA-256"><?= icon('copy', 13) ?></button>
                    </td>
                    <td class="nowrap">
                        <?php if (!empty($info['sealed'])): ?>
                        <span class="badge ok" title="Encrypted in storage/vault/<?= h($fname) ?>.lpv · delivered by /api/runtime.php">LPX1 sealed</span>
                        <?php else: ?>
                        <a class="link" href="<?= h($root . '/' . $fname) ?>" target="_blank" rel="noopener"><?= icon('external', 13) ?> open</a>
                        <?php endif; ?>
                    </td>
                    <?php else: ?>
                    <td colspan="3">
                        <?php if ($fname === 'loopixClient.sh'): ?>
                        <span class="badge">Optional</span>
                        <?php else: ?>
                        <span class="badge bad">Missing</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-16">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('upload', 16) ?> Publish update</div>
            <div class="card-sub">Set the version / supported Free Fire versions and optionally upload fresh runtime files. Uploads are validated, sealed with AES-256-GCM into <code>storage/vault/</code> and never stored in the web root. Every publish is recorded in release history.</div>
        </div>
    </div>
    <form method="post" action="<?= h($self) ?>" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="act" value="publish">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div>
            <label class="fl" for="pubVer">Loader version</label>
            <input class="input" id="pubVer" type="text" name="version" value="<?= h($curVer) ?>" maxlength="48" placeholder="e.g. 2.4.0" pattern="[A-Za-z0-9._+\-]+">
            <div class="field-hint">Letters, digits, dot, dash, underscore, plus.</div>
        </div>
        <div>
            <label class="fl" for="pubFF">Supported Free Fire versions</label>
            <textarea class="input" id="pubFF" name="ff_versions" rows="3" placeholder="One version per line, e.g. 1.112.1"><?= h($ffCur) ?></textarea>
            <div class="field-hint">One per line or comma separated. The loader rejects other Free Fire versions.</div>
        </div>
        <div class="span-all">
            <label class="fl" for="pubLog">Changelog / release notes</label>
            <textarea class="input" id="pubLog" name="changelog" rows="3" maxlength="1000" placeholder="What changed in this release?"></textarea>
        </div>
        <div class="span-all">
            <label class="fl" for="pubBulk">Upload all runtime files at once <span class="muted small">(multi-select)</span></label>
            <input class="input file" id="pubBulk" type="file" name="file_bulk[]" multiple>
            <div class="field-hint">Select any combination of <code>lpxctl</code>, <code>netd_helper</code>, <code>msm_dma.ko</code> and legacy <code>loopixClient.sh</code> in one picker. Files are matched by filename, validated and sealed individually; you can also use the individual boxes below.</div>
        </div>
        <div>
            <label class="fl" for="pubCtl">lpxctl</label>
            <input class="input file" id="pubCtl" type="file" name="file_ctl">
            <div class="field-hint">Static ARM64 ELF (native runtime controller; new system required, loader also has a sealed fallback).</div>
        </div>
        <div>
            <label class="fl" for="pubDaemon">netd_helper</label>
            <input class="input file" id="pubDaemon" type="file" name="file_daemon">
            <div class="field-hint">Static ARM64 ELF (hardened in-guest daemon, new system required).</div>
        </div>
        <div>
            <label class="fl" for="pubDriver">msm_dma.ko</label>
            <input class="input file" id="pubDriver" type="file" name="file_driver">
            <div class="field-hint">ELF kernel module, ABI v3+ with live unload (new system required).</div>
        </div>
        <div>
            <label class="fl" for="pubScript">loopixClient.sh <span class="muted small">(legacy, optional)</span></label>
            <input class="input file" id="pubScript" type="file" name="file_script" accept=".sh,text/x-shellscript">
            <div class="field-hint">Legacy shell script for older loaders, must start with <code>#!</code>. Leave empty for the new system.</div>
        </div>
        <div class="form-actions span-all">
            <button class="btn" type="submit"><?= icon('upload', 16) ?> Publish release</button>
            <span class="field-hint">Version / supported versions are always written; files are replaced only when selected.</span>
        </div>
    </form>
</div>

<div class="card card-table mt-16">
    <div class="card-pad card-h">
        <div>
            <div class="card-title"><?= icon('clock', 16) ?> Release history</div>
            <div class="card-sub">Last 20 publishes with file snapshots.</div>
        </div>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Version</th><th>Free Fire versions</th><th>Changelog</th><th>Files</th><th>Published</th></tr></thead>
            <tbody>
            <?php if (!$releases): ?>
                <tr><td colspan="5"><div class="empty">No releases recorded yet. Publish the first update above.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($releases as $r):
                $fj = json_decode((string)$r['files_json'], true);
                $files = is_array($fj) ? $fj : [];
            ?>
            <tr>
                <td class="nowrap"><span class="badge info mono">v<?= h($r['version'] !== '' ? $r['version'] : '0') ?></span></td>
                <td>
                    <?php if ($r['ff_versions'] !== ''): ?><span class="small"><?= h($r['ff_versions']) ?></span><?php else: ?><span class="muted">—</span><?php endif; ?>
                </td>
                <td class="small"><?= $r['changelog'] !== '' ? h($r['changelog']) : '<span class="muted">—</span>' ?></td>
                <td>
                    <?php if ($files): ?>
                    <div class="chips">
                        <?php foreach ($files as $fn => $fi): ?>
                        <span class="chip mono" title="<?= h($fn . ' · ' . (isset($fi['sha256']) ? $fi['sha256'] : '')) ?>"><?= h($fn) ?><?= isset($fi['size']) ? ' · ' . h(fmt_bytes((int)$fi['size'])) : '' ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?><span class="muted">—</span><?php endif; ?>
                </td>
                <td class="nowrap muted small"><?= h(fmt_time((int)$r['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
