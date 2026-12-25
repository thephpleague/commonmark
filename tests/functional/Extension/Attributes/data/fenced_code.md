```php
echo 'attributes after';
```
{#after .classA}

~~~
tildes, with attributes on several lines
~~~
{.classA}
{.classB title="Title"}

{.before}
```
attributes before and after
```
{.after}

> ```
> in a block quote
> ```
> {.classA}

- in a loose list

  ```
  code
  ```
  {.classA}

- second item

```
attributes for the next block
```
{.classA}
Paragraph

> ```
> separated by a blank line
> ```
>
> {.quote}

```
end of the document
```
{.classA}
