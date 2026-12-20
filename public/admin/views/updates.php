<?php
// Loopix Client admin -- online updates / release manager.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$allPresent = $upFiles['lpxctl'] && $upFiles['netd_helper'] && $upFiles['msm_dma.ko'];
$updatesOnline = ($curVer !== '');
$liveId = $liveRelease ? (int)$liveRelease['id'] : 0;
$liveChangelog = $liveRelease ? trim((string)$liveRelease['changelog']) : '';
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
                <div class="card-title"><?= icon('upload', 16) ?> Live release</div>
                <div class="card-sub">Served to loaders through <code>loopix.version</code> and <code>/api/config.php</code>.</div>
            </div>
            <?php if ($updatesOnline): ?>
                <span class="badge ok">LIVE</span>
            <?php else: ?>
                <span class="badge warn">PAUSED</span>
            <?php endif; ?>
        </div>
        <?php if ($updatesOnline): ?>
        <dl class="kv">
            <div>
                <dt>Loader version</dt>
                <dd><code class="mono"><?= h($curVer) ?></code><?php if ($liveRelease): ?> <span class="muted small">release #<?= $liveId ?><?= (int)$liveRelease['updated_at'] > 0 ? ' · ' . h(fmt_time((int)$liveRelease['updated_at'])) : '' ?></span><?php endif; ?></dd>
            </div>
            <div>
                <dt>Supported Free Fire versions</dt>
                <dd>
                    <?php if ($ffVersions): ?>
                    <div class="chips"><?php foreach ($ffVersions as $fv): ?><span class="chip mono"><?= h($fv) ?></span><?php endforeach; ?></div>
                    <?php else: ?><span class="badge warn">Not set</span><?php endif; ?>
                </dd>
            </div>
            <?php if ($liveChangelog !== ''): ?>
            <div>
                <dt>Release notes</dt>
                <dd class="small"><?= nl2br(h($liveChangelog)) ?></dd>
            </div>
            <?php endif; ?>
            <div>
                <dt>Endpoints</dt>
                <dd>
                    <a class="link" href="<?= h($root) ?>/loopix.version" target="_blank" rel="noopener"><code class="mono"><?= h($root) ?>/loopix.version</code><?= icon('external', 12) ?></a>
                    <span class="muted"> · </span>
                    <a class="link" href="<?= h($root) ?>/api/manifest.php" target="_blank" rel="noopener"><code class="mono">manifest.php</code><?= icon('external', 12) ?></a>
                </dd>
            </div>
        </dl>
        <?php else: ?>
        <div class="alert warn" style="margin:0 0 12px">
            <?= icon('pause', 18) ?>
            <div class="alert-body">
                <div class="alert-title">Updates are paused</div>
                <div><code>loopix.version</code> is empty, so loader update checks fail and clients cannot load until a release is made live.</div>
            </div>
        </div>
        <?php endif; ?>
        <div class="mt-12">
            <a class="btn ghost sm" href="#releases"><?= icon('sliders', 14) ?> Manage releases</a>
        </div>
    </div>

    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('server', 16) ?> Runtime files <span class="badge ok">Sealed</span></div>
                <div class="card-sub">Encrypted at rest with AES-256-GCM (<code>storage/vault/*.lpv</code>); delivered only through <code>/api/runtime.php</code> with a license session (or driver client header). Required: <code>lpxctl</code>, <code>netd_helper</code>, <code>msm_dma.ko</code>. <code>loopixClient.sh</code> is legacy-only.</div>
            </div>
        </div>
        <div class="rf-list">
            <?php foreach ($upFiles as $fname => $info): ?>
            <div class="rf-row">
                <div class="rf-main">
                    <div class="rf-head">
                        <code class="mono rf-name"><?= h($fname) ?></code>
                        <?php if ($info): ?>
                            <?php if (!empty($info['sealed'])): ?>
                            <span class="badge ok" title="Encrypted in storage/vault/<?= h($fname) ?>.lpv · delivered by /api/runtime.php">LPX1 sealed</span>
                            <?php else: ?>
                            <a class="link" href="<?= h($root . '/' . $fname) ?>" target="_blank" rel="noopener"><?= icon('external', 13) ?> open</a>
                            <?php endif; ?>
                        <?php elseif ($fname === 'loopixClient.sh'): ?>
                            <span class="badge">Optional</span>
                        <?php else: ?>
                            <span class="badge bad">Missing</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($info): ?>
                    <div class="rf-meta">
                        <span><?= h(fmt_bytes((int)$info['size'])) ?></span>
                        <span>·</span>
                        <span class="mono" title="<?= h($info['sha']) ?>"><?= h(substr($info['sha'], 0, 12)) ?>…</span>
                        <button type="button" class="btn ghost icon sm" data-copy="<?= h($info['sha']) ?>" title="Copy SHA-256" aria-label="Copy SHA-256"><?= icon('copy', 12) ?></button>
                        <span>·</span>
                        <span><?= h(fmt_time((int)$info['mtime'])) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card mt-16" id="releases">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('sliders', 16) ?> Release manager</div>
            <div class="card-sub">Add, edit, pause, delete and switch live releases. The live release is what loaders receive. Pausing or deleting the live release promotes the newest active release; if none is left, updates are paused. Deleting history never touches the sealed runtime files.</div>
        </div>
        <button type="button" class="btn sm" data-open-dialog="dlgReleaseNew"><?= icon('plus', 15) ?> New release</button>
    </div>
    <?php if (!$releases): ?>
    <div class="empty">No releases yet. Click <b>New release</b> to add one, or publish with files below.</div>
    <?php else: ?>
    <div class="rel-list">
        <?php foreach ($releases as $r):
            $rid = (int)$r['id'];
            $isLive = ((int)$r['live'] === 1);
            $isPaused = ((string)($r['status'] ?? 'active') === 'paused');
            $rVer = (string)$r['version'];
            $rFf = release_parse_ff((string)$r['ff_versions']);
            $rNote = trim((string)$r['changelog']);
            $fj = json_decode((string)$r['files_json'], true);
            $files = is_array($fj) ? $fj : [];
            $created = (int)$r['created_at'];
            $updated = (int)($r['updated_at'] ?? 0);
        ?>
        <div class="rel-row<?= $isLive ? ' live' : '' ?>">
            <div class="rel-main">
                <div class="rel-head">
                    <span class="rel-ver mono">v<?= h($rVer !== '' ? $rVer : '0') ?></span>
                    <?php if ($isLive): ?>
                    <span class="badge ok">LIVE</span>
                    <?php elseif ($isPaused): ?>
                    <span class="badge warn">PAUSED</span>
                    <?php else: ?>
                    <span class="badge info">ACTIVE</span>
                    <?php endif; ?>
                    <?php if ($rFf): ?>
                    <span class="chips"><?php foreach ($rFf as $fv): ?><span class="chip mono">FF <?= h($fv) ?></span><?php endforeach; ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($rNote !== ''): ?>
                <div class="rel-note"><?= nl2br(h($rNote)) ?></div>
                <?php endif; ?>
                <?php if ($files): ?>
                <div class="chips">
                    <?php foreach ($files as $fn => $fi): ?>
                    <span class="chip mono" title="<?= h($fn . ' · ' . (isset($fi['sha256']) ? $fi['sha256'] : '')) ?>"><?= h($fn) ?><?= isset($fi['size']) ? ' · ' . h(fmt_bytes((int)$fi['size'])) : '' ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="rel-meta">
                    <span>Release #<?= $rid ?></span>
                    <span>Published <?= h(fmt_time($created)) ?></span>
                    <?php if ($updated > 0 && $updated > $created): ?><span>Edited <?= h(fmt_time($updated)) ?></span><?php endif; ?>
                </div>
            </div>
            <div class="rel-acts">
                <?php if (!$isLive): ?>
                <form method="post" action="<?= h($self) ?>">
                    <input type="hidden" name="act" value="release_op">
                    <input type="hidden" name="page" value="updates">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= $rid ?>">
                    <input type="hidden" name="op" value="make_live">
                    <button class="btn sm soft" type="submit" title="Make this the live release"><?= icon('check', 14) ?> Make live</button>
                </form>
                <?php endif; ?>
                <?php if ($isPaused): ?>
                <form method="post" action="<?= h($self) ?>">
                    <input type="hidden" name="act" value="release_op">
                    <input type="hidden" name="page" value="updates">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= $rid ?>">
                    <input type="hidden" name="op" value="resume">
                    <button class="btn sm ghost" type="submit"><?= icon('play', 14) ?> Resume</button>
                </form>
                <?php else: ?>
                <form method="post" action="<?= h($self) ?>"<?= $isLive ? ' data-confirm="' . h('Pause live release v' . $rVer . '? The newest active release becomes live, or updates go offline if none is left.') . '"' : '' ?>>
                    <input type="hidden" name="act" value="release_op">
                    <input type="hidden" name="page" value="updates">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= $rid ?>">
                    <input type="hidden" name="op" value="pause">
                    <button class="btn sm warn-soft" type="submit"><?= icon('pause', 14) ?> Pause</button>
                </form>
                <?php endif; ?>
                <button type="button" class="btn sm ghost" data-open-dialog="dlgRel<?= $rid ?>"><?= icon('edit', 14) ?> Edit</button>
                <form method="post" action="<?= h($self) ?>" data-confirm="<?= h('Delete release v' . $rVer . ' from history? Sealed runtime files stay untouched. If it is live, the newest active release becomes live.') ?>">
                    <input type="hidden" name="act" value="release_op">
                    <input type="hidden" name="page" value="updates">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= $rid ?>">
                    <input type="hidden" name="op" value="delete">
                    <button class="btn sm ghost danger-t" type="submit"><?= icon('trash', 14) ?> Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php /* ---- dialogs: new release + edit per release ---- */ ?>
<dialog class="modal" id="dlgReleaseNew" aria-labelledby="dlgReleaseNewT">
    <form method="post" action="<?= h($self) ?>">
        <input type="hidden" name="act" value="release_save">
        <input type="hidden" name="page" value="updates">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" value="0">
        <div class="modal-h">
            <div>
                <div class="modal-title" id="dlgReleaseNewT"><?= icon('plus', 16) ?> New release</div>
                <div class="card-sub">Add a release to the manager. It can be made live right away or kept on hold.</div>
            </div>
            <button type="button" class="btn ghost icon sm" data-close-dialog aria-label="Close"><?= icon('x', 15) ?></button>
        </div>
        <div class="modal-b">
            <div class="form-grid">
                <div>
                    <label class="fl" for="newRelVer">Loader version</label>
                    <input class="input" id="newRelVer" type="text" name="version" value="" maxlength="48" placeholder="e.g. 2.0.4" pattern="[A-Za-z0-9._+\-]+" required>
                    <div class="field-hint">Letters, digits, dot, dash, underscore, plus.</div>
                </div>
                <div>
                    <label class="fl" for="newRelFF">Supported Free Fire versions</label>
                    <textarea class="input" id="newRelFF" name="ff_versions" rows="3" placeholder="One version per line, e.g. 2.135.1" required><?= h($ffCur !== '' ? str_replace(', ', "\n", $ffCur) : '') ?></textarea>
                    <div class="field-hint">One per line or comma separated.</div>
                </div>
                <div class="span-all">
                    <label class="fl" for="newRelLog">Changelog / release notes</label>
                    <textarea class="input" id="newRelLog" name="changelog" rows="3" maxlength="1000" placeholder="What changed in this release?"></textarea>
                </div>
                <div class="span-all">
                    <label class="switch-row">
                        <span class="switch"><input type="checkbox" name="make_live" value="1" checked><span class="track"></span></span>
                        <span class="sw-text"><b>Make this the live release</b><small>Immediately serves this version + Free Fire versions through loopix.version / loopix.ffversions.</small></span>
                    </label>
                </div>
            </div>
        </div>
        <div class="modal-f">
            <button type="button" class="btn ghost" data-close-dialog>Cancel</button>
            <button type="submit" class="btn"><?= icon('plus', 15) ?> Add release</button>
        </div>
    </form>
</dialog>

<?php foreach ($releases as $r):
    $rid = (int)$r['id'];
    $isLive = ((int)$r['live'] === 1);
    $rVer = (string)$r['version'];
    $rFf = release_parse_ff((string)$r['ff_versions']);
?>
<dialog class="modal" id="dlgRel<?= $rid ?>" aria-labelledby="dlgRelT<?= $rid ?>">
    <form method="post" action="<?= h($self) ?>">
        <input type="hidden" name="act" value="release_save">
        <input type="hidden" name="page" value="updates">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" value="<?= $rid ?>">
        <div class="modal-h">
            <div>
                <div class="modal-title" id="dlgRelT<?= $rid ?>"><?= icon('edit', 16) ?> Edit release <code class="mono">v<?= h($rVer) ?></code></div>
                <div class="card-sub"><?= $isLive ? 'This release is live — edits are served immediately.' : 'Changes only affect this release entry.' ?></div>
            </div>
            <button type="button" class="btn ghost icon sm" data-close-dialog aria-label="Close"><?= icon('x', 15) ?></button>
        </div>
        <div class="modal-b">
            <div class="form-grid">
                <div>
                    <label class="fl" for="relVer<?= $rid ?>">Loader version</label>
                    <input class="input" id="relVer<?= $rid ?>" type="text" name="version" value="<?= h($rVer) ?>" maxlength="48" pattern="[A-Za-z0-9._+\-]+" required>
                </div>
                <div>
                    <label class="fl" for="relFF<?= $rid ?>">Supported Free Fire versions</label>
                    <textarea class="input" id="relFF<?= $rid ?>" name="ff_versions" rows="3" required><?= h(implode("\n", $rFf)) ?></textarea>
                </div>
                <div class="span-all">
                    <label class="fl" for="relLog<?= $rid ?>">Changelog / release notes</label>
                    <textarea class="input" id="relLog<?= $rid ?>" name="changelog" rows="4" maxlength="1000"><?= h((string)$r['changelog']) ?></textarea>
                </div>
                <?php if (!$isLive): ?>
                <div class="span-all">
                    <label class="switch-row">
                        <span class="switch"><input type="checkbox" name="make_live" value="1"><span class="track"></span></span>
                        <span class="sw-text"><b>Make this the live release</b><small>Overrides the current live release and serves these values immediately.</small></span>
                    </label>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="modal-f">
            <button type="button" class="btn ghost" data-close-dialog>Cancel</button>
            <button type="submit" class="btn"><?= icon('check', 15) ?> Save changes</button>
        </div>
    </form>
</dialog>
<?php endforeach; ?>

<div class="card mt-16">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('upload', 16) ?> Publish new release + upload files</div>
            <div class="card-sub">Creates a new live release immediately. Version and supported Free Fire versions are always written; runtime files are replaced only when selected, validated, sealed with AES-256-GCM into <code>storage/vault/</code> and never stored in the web root.</div>
        </div>
    </div>
    <form method="post" action="<?= h($self) ?>" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="act" value="publish">
        <input type="hidden" name="page" value="updates">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div>
            <label class="fl" for="pubVer">Loader version</label>
            <input class="input" id="pubVer" type="text" name="version" value="<?= h($curVer) ?>" maxlength="48" placeholder="e.g. 2.4.0" pattern="[A-Za-z0-9._+\-]+" required>
            <div class="field-hint">Letters, digits, dot, dash, underscore, plus.</div>
        </div>
        <div>
            <label class="fl" for="pubFF">Supported Free Fire versions</label>
            <textarea class="input" id="pubFF" name="ff_versions" rows="3" placeholder="One version per line, e.g. 2.135.1" required><?= h(str_replace(', ', "\n", $ffCur)) ?></textarea>
            <div class="field-hint">One per line or comma separated. The loader rejects other Free Fire versions.</div>
        </div>
        <div class="span-all">
            <label class="fl" for="pubLog">Changelog / release notes</label>
            <textarea class="input" id="pubLog" name="changelog" rows="3" maxlength="1000" placeholder="What changed in this release?"></textarea>
        </div>
        <div class="span-all">
            <div class="divider" style="margin:2px 0 10px"></div>
            <label class="fl" for="pubBulk">Runtime files — optional <span class="muted small">(upload all at once, multi-select)</span></label>
            <input class="input file" id="pubBulk" type="file" name="file_bulk[]" multiple>
            <div class="field-hint">Select any combination of <code>lpxctl</code>, <code>netd_helper</code>, <code>msm_dma.ko</code> and legacy <code>loopixClient.sh</code> in one picker. Files are matched by filename, validated and sealed individually; you can also use the individual boxes below.</div>
        </div>
        <div>
            <label class="fl" for="pubCtl">lpxctl</label>
            <input class="input file" id="pubCtl" type="file" name="file_ctl">
            <div class="field-hint">Static ARM64 ELF (native runtime controller; loader also has a sealed fallback).</div>
        </div>
        <div>
            <label class="fl" for="pubDaemon">netd_helper</label>
            <input class="input file" id="pubDaemon" type="file" name="file_daemon">
            <div class="field-hint">Static ARM64 ELF (hardened in-guest daemon).</div>
        </div>
        <div>
            <label class="fl" for="pubDriver">msm_dma.ko</label>
            <input class="input file" id="pubDriver" type="file" name="file_driver">
            <div class="field-hint">ELF kernel module, ABI v3+ with live unload; must be non-PIC (no GOT relocations).</div>
        </div>
        <div>
            <label class="fl" for="pubScript">loopixClient.sh <span class="muted small">(legacy, optional)</span></label>
            <input class="input file" id="pubScript" type="file" name="file_script" accept=".sh,text/x-shellscript">
            <div class="field-hint">Legacy shell script for older loaders, must start with <code>#!</code>. Leave empty for the new system.</div>
        </div>
        <div class="form-actions span-all">
            <button class="btn" type="submit"><?= icon('upload', 16) ?> Publish live release</button>
            <span class="field-hint">Leave all file boxes empty to publish only the version / FF list change.</span>
        </div>
    </form>
</div>
