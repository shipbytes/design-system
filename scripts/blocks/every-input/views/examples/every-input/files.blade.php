<x-ds::file-upload
    name="timetables[]"
    label="Timetables"
    help="PDF, up to 10 MB each."
    :multiple="true"
    accept=".pdf"
    :maxSize="10 * 1024 * 1024"
    :files="[
        ['id' => 1, 'name' => 'summer-2027.pdf', 'size' => 482000, 'status' => 'uploading', 'progress' => 40],
        ['id' => 2, 'name' => 'winter-2027.pdf', 'size' => 391000, 'status' => 'done', 'href' => '#timetables'],
    ]"
/>
<x-ds::file-upload
    name="terms_pdf"
    label="Conditions of carriage"
    help="One PDF, up to 10 MB."
    accept=".pdf"
    :maxSize="10 * 1024 * 1024"
    required
    error="conditions-2027.pdf is over 10 MB."
    :files="[
        ['id' => 3, 'name' => 'conditions-2027.pdf', 'size' => 14200000, 'status' => 'failed', 'error' => 'Over 10 MB.'],
    ]"
/>

<x-ds::avatar-upload name="logo" label="Logo" help="Square, at least 256 pixels." shape="square" alt="Tidewater Ferries" :outputSize="256" outputType="image/png" />
<x-ds::avatar-upload name="photo" label="Your photo" help="JPEG, PNG or WebP, up to 2 MB." alt="Mara Okafor" :maxSize="2 * 1024 * 1024" error="That file is not a picture we can read." />

<x-ds::color-picker name="brand" label="Brand colour" help="Buttons and links on tickets." value="#0e7490" contrastWith="#ffffff" />
<x-ds::color-picker name="accent" label="Highlight colour" help="Behind delayed sailings." value="#fde04" error="Enter a colour like #fde047." />

<x-ds::color-picker
    name="label_colour"
    label="Label colour"
    help="Just the presets, no script needed."
    :presetsOnly="true"
    :swatches="['#64748b' => 'Grey', '#0e7490' => 'Teal', '#16a34a' => 'Green', '#d97706' => 'Amber', '#dc2626' => 'Red']"
    value="#0e7490"
/>
<x-ds::color-picker name="legacy_colour" label="Old brand colour" help="Kept for tickets printed before 2026." value="#1e3a8a" disabled />
