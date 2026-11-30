<?php

Kirby::plugin('yourname/snippet-options', [
    'pageMethods' => [
        'getCurrentAndGlobalSnippets' => function () {
            $options = [];
            $templatesRoot = kirby()->root('snippets') . '/templates';
            
            // 1. Collect Local Page Sections
            $templateName = ucfirst($this->intendedTemplate()->name());
            $pageSectionsFolder = $templatesRoot . '/' . $templateName . '/sections';
            $localSnippets = [];

            if (is_dir($pageSectionsFolder)) {
                $files = array_diff(scandir($pageSectionsFolder), ['.', '..', '.DS_Store']);
                foreach ($files as $file) {
                    // EXCLUSION: Skip index.php, non-php files, AND files starting with an underscore
                    if (str_ends_with($file, '.php') && $file !== 'index.php' && !str_starts_with($file, '_')) {
                        $name = substr($file, 0, -4);
                        
                        $parts = explode('_', $name, 2);
                        $order = (isset($parts[1]) && is_numeric($parts[0])) ? (int)$parts[0] : 999;
                        $cleanLabel = preg_replace('/^\d+_(.*)$/', '$1', $name);

                        $localSnippets[] = [
                            'order' => $order,
                            'text'  => 'Local: ' . ucfirst($cleanLabel),
                            'value' => $name
                        ];
                    }
                }
            }

            // 2. Collect Global Sections (from components/sections and templates/globals)
            $globalSnippets = [];
            $seenValues = [];

            $sectionsFolder = kirby()->root('snippets') . '/sections';
            $legacyGlobalsFolder = $templatesRoot . '/globals';

            $foldersToScan = [];
            if (is_dir($sectionsFolder)) {
                $foldersToScan['sections'] = $sectionsFolder;
            }
            if (is_dir($legacyGlobalsFolder)) {
                $foldersToScan['global'] = $legacyGlobalsFolder;
            }

            foreach ($foldersToScan as $prefix => $baseFolder) {
                $subfolders = array_diff(scandir($baseFolder), ['.', '..', '.DS_Store']);
                foreach ($subfolders as $sub) {
                    if (str_starts_with($sub, '_')) {
                        continue;
                    }

                    $subPath = $baseFolder . '/' . $sub;
                    if (!is_dir($subPath)) {
                        continue;
                    }

                    $cleanSub = preg_replace('/^\d+_(.*)$/', '$1', $sub);
                    $displayFolder = (strcasecmp($cleanSub, 'FAQs') === 0 || strcasecmp($cleanSub, 'FAQ') === 0) ? 'FAQ' : ucfirst($cleanSub);

                    $files = array_diff(scandir($subPath), ['.', '..', '.DS_Store']);
                    foreach ($files as $file) {
                        if (!str_ends_with($file, '.php') || str_starts_with($file, '_')) {
                            continue;
                        }

                        $fileName = substr($file, 0, -4);
                        
                        $val = ($prefix === 'sections') ? 'sections/' . $sub . '/' . $fileName : 'global/' . $sub . '/' . $fileName;

                        $canonicalVal = $val;
                        if (strcasecmp($sub, 'FAQs') === 0) {
                            $canonicalVal = ($prefix === 'sections') ? 'sections/FAQ/' . $fileName : 'global/FAQ/' . $fileName;
                        }

                        if (isset($seenValues[$canonicalVal])) {
                            continue;
                        }
                        $seenValues[$canonicalVal] = true;

                        $label = 'Global: ' . $displayFolder . '/' . $fileName;
                        $sortKey = strtolower($displayFolder) . '_' . ($fileName === 'index' ? '00_index' : $fileName);

                        $globalSnippets[] = [
                            'sortKey' => $sortKey,
                            'text'    => $label,
                            'value'   => $canonicalVal
                        ];

                        if (strcasecmp($sub, 'FAQs') === 0 && !isset($seenValues[$val])) {
                            $seenValues[$val] = true;
                            $globalSnippets[] = [
                                'sortKey' => strtolower($displayFolder) . '_99_faqs_' . $fileName,
                                'text'    => 'Global: FAQs/' . $fileName,
                                'value'   => $val
                            ];
                        }
                    }
                }
            }

            // 3. Sort structural arrays
            usort($localSnippets, fn($a, $b) => $a['order'] <=> $b['order']);
            usort($globalSnippets, fn($a, $b) => strcmp($a['sortKey'], $b['sortKey']));

            // 4. Merge stacks sequentially
            $merged = array_merge($localSnippets, $globalSnippets);

            return array_map(fn($item) => [
                'text'  => $item['text'],
                'value' => $item['value']
            ], $merged);
        },
        'resolvedCta' => function (string $type = 'contact') {
            // 1. Check if current page has CTA defined
            if ($this->cta()->isNotEmpty()) {
                // For subpages with ctaOverride toggle: only use if override is true
                if (!$this->ctaOverride()->exists() || $this->ctaOverride()->toBool()) {
                    return $this->cta();
                }
            }

            // 2. Walk up parent pages
            foreach ($this->parents() as $parent) {
                if ($parent->cta()->isNotEmpty()) {
                    return $parent->cta();
                }
            }

            // 3. Fallback to site global CTA or career page
            $site = $this->site();
            if ($type === 'career') {
                $careerPage = $site->find('career');
                if ($careerPage && $careerPage->cta()->isNotEmpty()) {
                    return $careerPage->cta();
                }
                if ($site->ctaCareer()->isNotEmpty()) {
                    return $site->ctaCareer();
                }
            }
            return $site->ctaContact();
        },
        'subpageCountInfo' => function () {
            $template = $this->intendedTemplate()->name();
            $czechPlural = function ($count, $one, $few, $many) {
                if ($count === 1) return '1 ' . $one;
                if ($count >= 2 && $count <= 4) return $count . ' ' . $few;
                return $count . ' ' . $many;
            };

            switch ($template) {
                case 'projects':
                    $count = $this->children()->listed()->count();
                    return $czechPlural($count, 'realizace', 'realizace', 'realizací');
                case 'services':
                    $count = $this->children()->listed()->count();
                    return $czechPlural($count, 'služba', 'služby', 'služeb');
                case 'about':
                    $count = $this->children()->listed()->count();
                    return $czechPlural($count, 'člen týmu', 'členové týmu', 'členů týmu');
                case 'feed':
                    $count = $this->children()->listed()->count();
                    return $czechPlural($count, 'článek', 'články', 'článků');
                case 'career':
                    $jobs = $this->children()->filterBy('intendedTemplate', 'job')->listed();
                    if ($jobs->isEmpty()) {
                        $jobs = $this->index()->filterBy('intendedTemplate', 'job')->listed();
                    }
                    $count = $jobs->count();
                    return $czechPlural($count, 'otevřená pozice', 'otevřené pozice', 'otevřených pozic');
                case 'home':
                    return 'Úvodní stránka';
                case 'contact':
                    return 'Kontaktní údaje a showroom';
                default:
                    $count = $this->children()->listed()->count();
                    if ($count > 0) {
                        return $czechPlural($count, 'podstránka', 'podstránky', 'podstránek');
                    }
                    return '';
            }
        },
        'panelCardImage' => function () {
            $isPhoto = function ($file) {
                return $file && !in_array(strtolower($file->extension()), ['svg', 'ico']);
            };

            // 1. Zkusíme vlastní cover (pokud to není SVG)
            if ($this->cover()->isNotEmpty() && $cov = $this->cover()->toFile()) {
                if ($isPhoto($cov)) return $cov;
            }
            // 2. Zkusíme vlastní první fotografii (ignorujeme SVG ikony)
            foreach ($this->images() as $img) {
                if ($isPhoto($img)) return $img;
            }
            // 3. Zkusíme cover/photo/image první zalistované podstránky
            foreach ($this->children()->listed() as $child) {
                if ($child->cover()->isNotEmpty() && $cov = $child->cover()->toFile()) {
                    if ($isPhoto($cov)) return $cov;
                }
                if ($child->photo()->isNotEmpty() && $photo = $child->photo()->toFile()) {
                    if ($isPhoto($photo)) return $photo;
                }
                foreach ($child->images() as $cImg) {
                    if ($isPhoto($cImg)) return $cImg;
                }
            }
            // 4. Zkusíme hlouběji zanořené podstránky
            foreach ($this->children() as $sub) {
                foreach ($sub->children()->listed() as $subchild) {
                    if ($subchild->cover()->isNotEmpty() && $cov = $subchild->cover()->toFile()) {
                        if ($isPhoto($cov)) return $cov;
                    }
                    if ($subchild->photo()->isNotEmpty() && $photo = $subchild->photo()->toFile()) {
                        if ($isPhoto($photo)) return $photo;
                    }
                    foreach ($subchild->images() as $scImg) {
                        if ($isPhoto($scImg)) return $scImg;
                    }
                }
            }
            return null;
        }
    ]
]);