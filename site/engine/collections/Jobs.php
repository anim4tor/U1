<?php
return function () {
	$career = page('career');
	if (!$career) {
		return new Pages();
	}
	$jobs = $career->children()->filterBy('intendedTemplate', 'job')->listed();
	if ($jobs->isNotEmpty()) {
		return $jobs;
	}
	$positions = $career->find('positions');
	if ($positions) {
		return $positions->children()->listed();
	}
	return new Pages();
};
