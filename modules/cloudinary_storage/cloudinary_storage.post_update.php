<?php

/**
 * @file
 * Post update functions for the cloudinary_storage module.
 */

/**
 * Rebuild the container for the new memory cache bin of the module.
 */
function cloudinary_storage_post_update_memory_cache_bin(): void {
  // Empty: running a post update rebuilds the container, which declares the
  // cache.cloudinary_storage_memory service (Redmine #73045).
}
