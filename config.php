<?php
declare(strict_types=1);

const APP_DEBUG = false;
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'loop_local';
const DB_USER = 'root';
const DB_PASS = '';
const DB_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=loop_local;charset=utf8mb4';
const TOKEN_TTL_DAYS = 30;
const BAN_DAYS = 7;
const DEFAULT_CLASS_IMAGE = 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=900';
const DEFAULT_LOCATION = 'ရန်ကုန်မြို့';

const CATEGORIES = [
    'Music',
    'Sports',
    'Tech',
    'Arts',
    'Dance',
    'Languages',
    'Nursing',
    'Hospitality',
    'Business Management',
];

const CATEGORY_LABELS = [
    'Music' => 'ဂီတ',
    'Sports' => 'အားကစား',
    'Tech' => 'နည်းပညာ',
    'Arts' => 'အနုပညာ',
    'Dance' => 'အက',
    'Languages' => 'ဘာသာစကားများ',
    'Nursing' => 'သူနာပြု',
    'Hospitality' => 'ဧည့်ဝတ်ပြုရေး',
    'Business Management' => 'စီးပွားရေးစီမံခန့်ခွဲမှု',
];
