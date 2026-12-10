<li class="header-section-name">
    <p>Properties<span>Manage properties.</span></p>
</li>

<li <?php echo ((strpos(ADMIN_BASE_URL, '/vendors/property/') !== false) ? 'class="active"' : '') ?>>
    <a href="vendors/property/"><i class="fi fi-rr-city"></i> Property Vendors</a>
    <div class="side-menu">
        <ul>
            <li><a href="vendors/property/list/"><i class="fi-rr-apps-sort"></i> All properties</a></li>
            <li><a href="vendors/property/add/"><i class="fi fi-rr-add"></i> Add new property</a></li>
            <li><a href="vendors/property/amenities/"><i class="fi fi-rr-star"></i> Manage amenities</a>
            </li>
            <li><a href="vendors/property/room/"><i class="fi fi-rr-door-open"></i> Manage room
                    types</a>
            </li>
            <li><a href="vendors/property/upload/"><i class="fi fi-rr-file-upload"></i> Upload properties</a></li>
        </ul>
    </div>
    <div class="bottom-menu">
        <ul>
            <li><a href="vendors/property/list/"><i class="fi-rr-apps-sort"></i> All properties</a></li>
            <li><a href="vendors/property/add/"><i class="fi fi-rr-add"></i> Add new property</a></li>
            <li><a href="vendors/property/amenities/"><i class="fi fi-rr-star"></i> Manage amenities</a>
            </li>
            <li><a href="vendors/property/room/"><i class="fi fi-rr-door-open"></i> Manage room
                    types</a>
            </li>
            <li><a href="vendors/property/upload/"><i class="fi fi-rr-file-upload"></i> Upload properties</a></li>
        </ul>
    </div>
</li>

<?php require_once __DIR__ . '/system_section.php'; ?>