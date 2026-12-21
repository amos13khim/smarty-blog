CREATE DATABASE blog_test CHARACTER SET utf8mb4;
GRANT SELECT, INSERT, UPDATE, DELETE ON `blog\_test`.* TO 'blog'@'%';

USE blog_test;
SOURCE /docker-entrypoint-initdb.d/01-schema.sql
