<?php

return [
    'debug'  => true,
    'panel.install' => true,
    'home' => 'home',
    'languages' => true,
    'colors' => [
        '#f4ee32' => 'neon',
        '#ddf432' => 'lime',
        '#f4cd32' => 'yellow',
        '#f49a32' => 'orange',
        '#db6b57' => 'red',
        '#db5f7e' => 'crimson',
        '#d56ff7' => 'pink',
        '#986ff7' => 'purple',
        '#034dbc' => 'blue',
        '#b3bae7' => 'violet',
        '#afbec8' => 'grey',
        '#7fc2db' => 'marine',
        '#11b5bb' => 'cyan',
    ],
    'cache' => [
        'pages' => [
            'active' => false,
            'type'   => 'file',
            'ignore' => function ($page) {
                return true;
            }
        ],
        'social' => true
    ],
    'panel' => [
        'css' => 'public/assets/css/panel.custom.css'
    ],
    'instagram.token' => 'IGAARfnJ3rbYlBZAFpvSVZAGSGFLTVFMXzFRUm9kdmlQQzZArS2x6dkFQOUVkWDRDbGJSaWVDOEpXbDFQTldfSWoySkJJd29JNEpWREVweWd5RldwQU9HUV94eTdGeVUtRzJ0TDExVnVzZA2NmdnM2S19uMVlEY21kS2NKQVNZAU1VHSQZDZD',
    'linkedin.org_id' => 'urn:li:organization:18790224',
    'linkedin.token' => 'AQVpka3Ei6QC9lPfNKFV7-p8yoTpCkXZuHz8sAhn002y7QKqK5MJo92OJhjvlw57dtxyfJFNZOf3e-A1n__OjBZZVUvlwtMDUmuABUv1s_D3tWTOXOLok68uVeBbWVQL6AyX6NHnWDB9_lHq9yEbPNfjZgxF9a0kzfoqBgn2Oy1Nw7Vf2wNJS9cxWjrM-iEGNb8baTIWNMexMSCqNagDo0zY6OvedKmPcYkQmDXnXdV09kWel7LjWS2eMXRy3j9k8_rOwF0r881Utv7dxk1i6nDXd8g__YBlbj9ww1VI80sojS8jVRVNKalhXyNvYTOLFjbtXIigc10sN6VjS2lM1l_IZaZL3Q',
    'u1.branch-switcher' => [
        'enabled' => false
    ],
    'u1.git-content' => [
        'enabled'  => true,
        'repo'     => 'anim4tor/U1',
        'token'    => getenv('GITHUB_TOKEN') ?: (file_exists(dirname(__DIR__, 2) . '/.env') ? (@parse_ini_file(dirname(__DIR__, 2) . '/.env')['GITHUB_TOKEN'] ?? null) : null) ?: '',
        'branches' => ['content', 'design', 'v1', 'v2', 'v3', 'main'],
        'secret'   => 'maiden37',
        'author'   => [
            'name'  => 'Kirby Panel (Server)',
            'email' => 'panel@u1.cz'
        ]
    ],
    'hooks' => [
        'file.update:after' => function ($newFile, $oldFile) {
            $parent = $newFile->parent();
            $isProject = $parent instanceof Kirby\Cms\Page && ($parent->intendedTemplate()->name() === 'project' || ($parent->parent() && $parent->parent()->slug() === 'projects'));
            if ($isProject) {
                $images = $parent->images()->filter(function ($img) {
                    return $img->template() !== 'logo' && $img->extension() !== 'svg';
                });
                $imageIndustries = $images->pluck('industry', ',', true);
                $imageSpaces     = $images->pluck('space', ',', true);

                $projectIndustries = $parent->industry()->split(',');
                $projectSpaces     = $parent->space()->split(',');

                $mergedIndustries = array_values(array_unique(array_filter(array_merge($projectIndustries, $imageIndustries))));
                $mergedSpaces     = array_values(array_unique(array_filter(array_merge($projectSpaces, $imageSpaces))));

                $newIndustry = implode(', ', $mergedIndustries);
                $newSpace    = implode(', ', $mergedSpaces);

                if ($newIndustry !== $parent->industry()->value() || $newSpace !== $parent->space()->value()) {
                    kirby()->impersonate('kirby');
                    $parent->update([
                        'industry' => $newIndustry,
                        'space'    => $newSpace,
                    ]);
                }
            }
        },
        'file.create:after' => function ($file) {
            $parent = $file->parent();
            $isProject = $parent instanceof Kirby\Cms\Page && ($parent->intendedTemplate()->name() === 'project' || ($parent->parent() && $parent->parent()->slug() === 'projects'));
            if ($isProject) {
                $images = $parent->images()->filter(function ($img) {
                    return $img->template() !== 'logo' && $img->extension() !== 'svg';
                });
                $imageIndustries = $images->pluck('industry', ',', true);
                $imageSpaces     = $images->pluck('space', ',', true);

                $projectIndustries = $parent->industry()->split(',');
                $projectSpaces     = $parent->space()->split(',');

                $mergedIndustries = array_values(array_unique(array_filter(array_merge($projectIndustries, $imageIndustries))));
                $mergedSpaces     = array_values(array_unique(array_filter(array_merge($projectSpaces, $imageSpaces))));

                $newIndustry = implode(', ', $mergedIndustries);
                $newSpace    = implode(', ', $mergedSpaces);

                if ($newIndustry !== $parent->industry()->value() || $newSpace !== $parent->space()->value()) {
                    kirby()->impersonate('kirby');
                    $parent->update([
                        'industry' => $newIndustry,
                        'space'    => $newSpace,
                    ]);
                }
            }
        },
    ],
    'routes' => function ($kirby) {
      return [
          [
              'pattern' => '__review/comments',
              'method'  => 'GET|POST',
              'action'  => function () {
                  $host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
                  $isLocal = str_ends_with($host, '.test') || in_array($host, ['localhost', '127.0.0.1'], true);
                  if (!$isLocal) {
                      return new \Kirby\Http\Response('Forbidden', 'text/plain', 403);
                  }

                  $file = dirname(kirby()->root('site')) . '/logs/review-comments.json';
                  $dir  = dirname($file);
                  if (!is_dir($dir)) {
                      @mkdir($dir, 0755, true);
                  }

                  $readStore = function () use ($file): array {
                      if (!file_exists($file)) {
                          return ['nextId' => 1, 'agentStatus' => 'idle', 'comments' => []];
                      }
                      $decoded = json_decode((string)@file_get_contents($file), true);
                      if (!is_array($decoded) || !isset($decoded['comments']) || !is_array($decoded['comments'])) {
                          return ['nextId' => 1, 'agentStatus' => 'idle', 'comments' => []];
                      }
                      return [
                          'nextId'             => max(1, (int)($decoded['nextId'] ?? (count($decoded['comments']) + 1))),
                          'agentStatus'        => (string)($decoded['agentStatus'] ?? 'idle'),
                          'resolveRequestedAt' => (string)($decoded['resolveRequestedAt'] ?? ''),
                          'resolvedAt'         => (string)($decoded['resolvedAt'] ?? ''),
                          'comments'           => array_values($decoded['comments'])
                      ];
                  };

                  $writeStore = function (array $store) use ($file): void {
                      $store['updatedAt'] = date('c');
                      @file_put_contents(
                          $file,
                          json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                      );
                  };

                  if (kirby()->request()->is('GET')) {
                      return \Kirby\Http\Response::json($readStore());
                  }

                  $raw  = file_get_contents('php://input');
                  $body = json_decode((string)$raw, true);
                  if (!is_array($body)) {
                      return \Kirby\Http\Response::json(['status' => 'error', 'message' => 'Invalid JSON'], 400);
                  }

                  $store  = $readStore();
                  $action = (string)($body['action'] ?? 'add');

                  if ($action === 'add') {
                      $commentText = trim((string)($body['comment'] ?? ''));
                      if ($commentText === '') {
                          return \Kirby\Http\Response::json(['status' => 'error', 'message' => 'Empty comment'], 400);
                      }
                      $id = $store['nextId']++;
                      $entry = [
                          'id'              => $id,
                          'status'          => 'open',
                          'selectionType'   => in_array(($body['selectionType'] ?? 'element'), ['element', 'rect'], true) ? $body['selectionType'] : 'element',
                          'comment'         => $commentText,
                          'pathname'        => (string)($body['pathname'] ?? '/'),
                          'url'             => (string)($body['url'] ?? ''),
                          'pageTemplate'    => (string)($body['pageTemplate'] ?? ''),
                          'selector'        => (string)($body['selector'] ?? ''),
                          'label'           => (string)($body['label'] ?? ''),
                          'tagName'         => (string)($body['tagName'] ?? ''),
                          'classes'         => (string)($body['classes'] ?? ''),
                          'sectionSelector' => (string)($body['sectionSelector'] ?? ''),
                          'sectionHeading'  => (string)($body['sectionHeading'] ?? ''),
                          'breadcrumb'      => (string)($body['breadcrumb'] ?? ''),
                          'textPreview'     => mb_substr(trim((string)($body['textPreview'] ?? '')), 0, 220),
                          'htmlSnippet'     => mb_substr((string)($body['htmlSnippet'] ?? ''), 0, 700),
                          'computedStyle'   => is_array($body['computedStyle'] ?? null) ? $body['computedStyle'] : [],
                          'rect'            => is_array($body['rect'] ?? null) ? $body['rect'] : null,
                          'elementsInRect'  => is_array($body['elementsInRect'] ?? null) ? array_slice($body['elementsInRect'], 0, 12) : [],
                          'createdAt'       => date('c')
                      ];
                      $store['comments'][] = $entry;
                      if (($store['agentStatus'] ?? 'idle') === 'done') {
                          $store['agentStatus'] = 'idle';
                      }
                      $writeStore($store);
                      return \Kirby\Http\Response::json(['status' => 'success', 'entry' => $entry, 'store' => $store]);
                  }

                  if ($action === 'trigger_resolve') {
                      $openCount = count(array_filter($store['comments'], function ($c) {
                          return ($c['status'] ?? 'open') !== 'resolved';
                      }));
                      if ($openCount === 0) {
                          return \Kirby\Http\Response::json(['status' => 'error', 'message' => 'No open comments'], 400);
                      }
                      $store['agentStatus'] = 'queued';
                      $store['resolveRequestedAt'] = date('c');
                      $writeStore($store);
                      return \Kirby\Http\Response::json(['status' => 'success', 'store' => $store]);
                  }

                  if ($action === 'ack_done') {
                      if (($store['agentStatus'] ?? '') === 'done') {
                          $store['agentStatus'] = 'idle';
                          $writeStore($store);
                      }
                      return \Kirby\Http\Response::json(['status' => 'success', 'store' => $store]);
                  }

                  if ($action === 'update') {
                      $targetId = (int)($body['id'] ?? 0);
                      foreach ($store['comments'] as &$c) {
                          if ((int)($c['id'] ?? 0) === $targetId) {
                              if (isset($body['comment'])) {
                                  $c['comment'] = trim((string)$body['comment']);
                              }
                              if (isset($body['status']) && in_array($body['status'], ['open', 'resolved'], true)) {
                                  $c['status'] = $body['status'];
                              }
                              if (isset($body['resolution'])) {
                                  $c['resolution'] = trim((string)$body['resolution']);
                              }
                              $c['updatedAt'] = date('c');
                              break;
                          }
                      }
                      unset($c);
                      $writeStore($store);
                      return \Kirby\Http\Response::json(['status' => 'success', 'store' => $store]);
                  }

                  if ($action === 'delete') {
                      $targetId = (int)($body['id'] ?? 0);
                      $store['comments'] = array_values(array_filter($store['comments'], function ($c) use ($targetId) {
                          return (int)($c['id'] ?? 0) !== $targetId;
                      }));
                      $writeStore($store);
                      return \Kirby\Http\Response::json(['status' => 'success', 'store' => $store]);
                  }

                  if ($action === 'clear_resolved') {
                      $store['comments'] = array_values(array_filter($store['comments'], function ($c) {
                          return ($c['status'] ?? 'open') !== 'resolved';
                      }));
                      $writeStore($store);
                      return \Kirby\Http\Response::json(['status' => 'success', 'store' => $store]);
                  }

                  return \Kirby\Http\Response::json(['status' => 'error', 'message' => 'Unknown action'], 400);
              }
          ],
          [
              'pattern' => ['zadani', 'zadani-z-hovoru'],
              'action'  => function () {
                  $file = kirby()->root('index') . '/public/zadani.html';
                  if (!file_exists($file)) {
                      $file = kirby()->root('index') . '/zadani.html';
                  }
                  if (!file_exists($file)) {
                      $file = dirname(kirby()->root('site')) . '/public/zadani.html';
                  }
                  if (file_exists($file)) {
                      return new \Kirby\Http\Response(file_get_contents($file), 'text/html');
                  }
                  return site()->errorPage();
              }
          ],
          [
              'pattern' => ['zadani-v5', 'zadani-stare', 'zadani-2026-11-02'],
              'action'  => function () {
                  $file = kirby()->root('index') . '/public/zadani-v5.html';
                  if (!file_exists($file)) {
                      $file = kirby()->root('index') . '/zadani-v5.html';
                  }
                  if (!file_exists($file)) {
                      $file = dirname(kirby()->root('site')) . '/public/zadani-v5.html';
                  }
                  if (file_exists($file)) {
                      return new \Kirby\Http\Response(file_get_contents($file), 'text/html');
                  }
                  return site()->errorPage();
              }
          ],
          [
              'pattern' => 'zadani/state',
              'method'  => 'GET|POST',
              'action'  => function () {
                  $locations = array_unique(array_filter([
                      kirby()->root('index') . '/public/zadani_state.json',
                      kirby()->root('index') . '/zadani_state.json',
                      dirname(kirby()->root('site')) . '/public/zadani_state.json',
                      dirname(kirby()->root('site')) . '/zadani_state.json',
                      __DIR__ . '/../../public/zadani_state.json',
                      __DIR__ . '/../../zadani_state.json'
                  ]));

                  if (kirby()->request()->is('POST')) {
                      $raw = file_get_contents('php://input');
                      $body = json_decode($raw, true);
                      if (!is_array($body)) {
                          $body = kirby()->request()->body()->data();
                      }
                      $data = [
                          'updated_at' => date('c'),
                          'checked'    => $body['checked'] ?? []
                      ];
                      $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                      foreach ($locations as $loc) {
                          $dir = dirname($loc);
                          if (!is_dir($dir)) {
                              @mkdir($dir, 0755, true);
                          }
                          @file_put_contents($loc, $json);
                      }
                      return \Kirby\Http\Response::json(['status' => 'success', 'data' => $data]);
                  }

                  // GET: return newest valid file
                  $newestData = null;
                  $newestTime = 0;
                  foreach ($locations as $loc) {
                      if (file_exists($loc)) {
                          $mtime = filemtime($loc);
                          $data = json_decode(file_get_contents($loc), true);
                          if (is_array($data) && isset($data['checked']) && $mtime >= $newestTime) {
                              $newestData = $data;
                              $newestTime = $mtime;
                          }
                      }
                  }
                  if ($newestData) {
                      return \Kirby\Http\Response::json($newestData);
                  }
                  return \Kirby\Http\Response::json(['checked' => []]);
              }
          ],
          [
              'pattern' => 'theme/save',
              'method' => 'POST',
              'action' => function () {
                $kirby = kirby();
                $generatorScript = $kirby->root('site') . '/components/atoms/Theme/save-theme.php';
                if (file_exists($generatorScript)) {
                    include($generatorScript);
                }
                return \Kirby\Http\Response::json(['status' => 'success', 'message' => 'Theme tokens saved successfully']);
              }
          ],
          [
              'pattern' => 'theme/sync-fonts',
              'method' => 'POST',
              'action' => function () {
                $kirby = kirby();
                $generatorScript = $kirby->root('site') . '/components/atoms/Theme/generate-fonts.php';
                if (file_exists($generatorScript)) {
                    ob_start();
                    include($generatorScript);
                    ob_end_clean();
                }
                return \Kirby\Http\Response::json(['status' => 'success', 'message' => 'Fonts synced successfully']);
              }
          ],
          [
              'pattern' => ['booking/(:any)/(:any)'],
              'action' => function ($collection,$id) {
                $host = explode('.',$_SERVER['HTTP_HOST']);
                $test = array_pop($host) == 'test' ? true : false;
                $eq = $test ? ';' : ':';
                return go("booking.json/collection{$eq}{$collection}/id{$eq}{$id}");
              }
          ],
          [
              'pattern' => ['ajax/projects/search', 'projects/search.json'],
              'action'  => function () {
                $q = trim((string)(get('q') ?? get('search') ?? ''));
                $allProjects = collection('Projects');
                $allImages = $allProjects->images()->filter(function ($f) {
                    return $f->template() !== 'logo' && $f->extension() !== 'svg';
                });

                $formatCount = function ($cnt) {
                    if ($cnt === 1) return '1 fotografie';
                    if ($cnt >= 2 && $cnt <= 4) return $cnt . ' fotografie';
                    return $cnt . ' fotografií';
                };

                $tagMap = [];

                $registerTag = function ($type, $category, $param, $rawText, $image = null) use (&$tagMap) {
                    $trimmed = trim((string)$rawText);
                    if ($trimmed === '') return;
                    $slug = \Kirby\Toolkit\Str::slug($trimmed);
                    if ($slug === '') return;

                    $key = $type . ':' . $slug;
                    if (!isset($tagMap[$key])) {
                        $tagMap[$key] = [
                            'id'       => $key,
                            'title'    => $trimmed,
                            'slug'     => $slug,
                            'type'     => $type,
                            'category' => $category,
                            'param'    => $param,
                            'count'    => 0,
                            'cover'    => null,
                            'url'      => url('projects') . '?' . $param . '=' . $slug
                        ];
                    }

                    if ($image) {
                        $tagMap[$key]['count']++;
                        if (!$tagMap[$key]['cover']) {
                            try {
                                $tagMap[$key]['cover'] = $image->resize(120, 90, 80)->url();
                            } catch (\Throwable $e) {
                                $tagMap[$key]['cover'] = $image->url();
                            }
                        }
                    }
                };

                // Scan all project photos
                foreach ($allImages as $img) {
                    foreach ($img->space()->split(',') as $s) {
                        $registerTag('space', 'Typ prostoru', 'space', $s, $img);
                    }
                    foreach ($img->industry()->split(',') as $i) {
                        $registerTag('industry', 'Odvětví', 'industry', $i, $img);
                    }
                    foreach ($img->tags()->split(',') as $t) {
                        $registerTag('tag', 'Tag', 'filter', $t, $img);
                    }
                }

                // Also scan project level tags
                foreach ($allProjects as $proj) {
                    foreach ($proj->space()->split(',') as $s) {
                        $registerTag('space', 'Typ prostoru', 'space', $s, null);
                    }
                    foreach ($proj->industry()->split(',') as $i) {
                        $registerTag('industry', 'Odvětví', 'industry', $i, null);
                    }
                    foreach ($proj->client()->split(',') as $c) {
                        $registerTag('client', 'Klient', 'client', $c, null);
                    }
                }

                // For tags without images directly attached yet, calculate matching images from project
                foreach ($tagMap as $key => &$tag) {
                    if ($tag['count'] === 0) {
                        $param = $tag['param'];
                        $slug = $tag['slug'];
                        $matchingImgs = $allImages->filter(function ($img) use ($param, $slug) {
                            $parent = $img->parent();
                            if ($parent) {
                                $projTags = array_map([\Kirby\Toolkit\Str::class, 'slug'], $parent->$param()->split(','));
                                if (in_array($slug, $projTags)) return true;
                            }
                            return false;
                        });
                        $tag['count'] = $matchingImgs->count();
                        if ($matchingImgs->first()) {
                            try {
                                $tag['cover'] = $matchingImgs->first()->resize(120, 90, 80)->url();
                            } catch (\Throwable $e) {
                                $tag['cover'] = $matchingImgs->first()->url();
                            }
                        }
                    }
                    $tag['count_label'] = $formatCount($tag['count']);
                }
                unset($tag);

                $results = array_values($tagMap);

                // Filter by query
                if ($q !== '') {
                    $qSlug = \Kirby\Toolkit\Str::slug($q);
                    $qLower = mb_strtolower($q);
                    $results = array_filter($results, function ($item) use ($qSlug, $qLower) {
                        $titleLower = mb_strtolower($item['title']);
                        return str_contains($titleLower, $qLower) 
                            || str_contains($item['slug'], $qSlug)
                            || str_contains(mb_strtolower($item['category']), $qLower);
                    });
                }

                // Sort by count descending
                usort($results, function ($a, $b) {
                    return $b['count'] <=> $a['count'];
                });

                return \Kirby\Http\Response::json(array_values($results));
              }
          ],
       
      ];
    },
];

