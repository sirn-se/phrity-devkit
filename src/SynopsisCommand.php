<?php

namespace Phrity\DevKit;

use LogicException;
use Roave\BetterReflection\BetterReflection;
use Roave\BetterReflection\Reflector\DefaultReflector;
use Roave\BetterReflection\Reflection\{
    ReflectionClass,
    ReflectionClassConstant,
    ReflectionMethod,
};
use Roave\BetterReflection\Reflection\Adapter\{
    ReflectionClassConstant as AdapterReflectionClassConstant,
    ReflectionMethod as AdapterReflectionMethod,
};
use Roave\BetterReflection\SourceLocator\Type\{
    AggregateSourceLocator,
    AutoloadSourceLocator,
    DirectoriesSourceLocator,
    PhpInternalSourceLocator,
};
use Roave\BetterReflection\SourceLocator\SourceStubber\ReflectionSourceStubber;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{
    InputInterface,
    InputOption,
};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class SynopsisCommand extends Command
{
    private FileHandler $fileHandler;
    private SymfonyStyle|null $style = null;

    public function __construct()
    {
        $this->fileHandler = new FileHandler();
        parent::__construct('synopsis');
    }

    protected function configure(): void
    {
        $this->setDescription('Create class synopsises.');
        $this->addOption('source', null, InputOption::VALUE_REQUIRED, 'Source directory');
        $this->addOption('target', null, InputOption::VALUE_REQUIRED, 'Target file');
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->style = (new SymfonyStyle($input, $output));

        $source = $input->getOption('source') ?? '.';
        if (!$this->fileHandler->isReadable($source) || !$this->fileHandler->isDirectory($source)) {
            throw new LogicException("Not a readable directory: '{$source}'");
        }
        $this->style()->text("Read from '{$source}'.");

        $target = $input->getOption('target') ?? './synopsis.txt';
        if (!$this->fileHandler->isWritable($target) || $this->fileHandler->isDirectory($target)) {
            throw new LogicException("Not a writable file: '{$target}'");
        }
        $this->style()->text("Write to '{$target}'.");

        $astLocator = (new BetterReflection())->astLocator();
        $sourceLocator = new AggregateSourceLocator([
            new DirectoriesSourceLocator(
                [$source],
                (new BetterReflection())->astLocator()
            ),
            new AutoloadSourceLocator($astLocator),
            new PhpInternalSourceLocator($astLocator, new ReflectionSourceStubber()),
        ]);
        $reflector = new DefaultReflector($sourceLocator);
        $result = $this->handleClasses($reflector);
        $this->fileHandler->putContents($target, $result);

        $this->style()->success("Saved synopsis to '{$target}'.");

        return 0;
    }

    private function handleClasses(DefaultReflector $reflector): string
    {
        $classes = array_map(function (ReflectionClass $class) {
            $parts = [];
            if ($class->isFinal()) {
                $parts[] = 'final';
            }
            if ($class->isAbstract()) {
                $parts[] = 'abstract';
            }
            if ($class->isEnum()) {
                $parts[] = 'enum';
            } elseif ($class->isInterface()) {
                $parts[] = 'inteface';
            } elseif ($class->isTrait()) {
                $parts[] = 'trait';
            } else {
                $parts[] = 'class';
            }
            $parts[] = $class->getName();
            if ($extends = $class->getParentClassName()) {
                $parts[] = "extends {$extends}";
            }
            if ($implements = $class->getInterfaceClassNames()) {
                $parts[] = "imlements " . implode(', ', $implements);
            }
            $classProfile = implode(' ', $parts);
            $classContent = implode("\n", array_filter([
                $this->handleTraits($class),
                $this->handleConstants($class),
                $this->handleMethods($class),
            ]));

            return "{$classProfile}\n{\n{$classContent}}\n";
        }, $reflector->reflectAllClasses());
        sort($classes);
        return implode("\n", $classes);
    }

    private function handleTraits(ReflectionClass $class): string
    {
        $traits = array_map(function (string $trait) {
            return "    use {$trait};";
        }, $class->getTraitNames());
        sort($traits);
        return $traits ? implode("\n", $traits) . "\n" : "";
    }

    private function handleConstants(ReflectionClass $class): string
    {
        $constants = array_map(function (ReflectionClassConstant $constant) {
            return "    public const {$constant->getName()};";
        }, $class->getImmediateConstants(AdapterReflectionClassConstant::IS_PUBLIC));
        sort($constants);
        return $constants ? implode("\n", $constants) . "\n" : "";
    }

    private function handleMethods(ReflectionClass $class): string
    {
        $methods = array_map(function (ReflectionMethod $method) {
            $parameters = array_map(function ($parameter) {
                $type = $parameter->getType() ?? 'mixed';
                $default = '';
                if ($parameter->isDefaultValueAvailable()) {
                    if ($parameter->isDefaultValueConstant()) {
                        $value = $parameter->getDefaultValueConstantName();
                    } else {
                        $value = json_encode($parameter->getDefaultValue());
                    }
                    $default = " = {$value}";
                }
                return "{$type} \${$parameter->getName()}{$default}";
            }, $method->getParameters());
            $parameters = implode(', ', $parameters);
            $return = '';
            if ($returnType = $method->getReturnType()) {
                $return = ": {$returnType}";
            }
            return "    public method {$method->getName()}({$parameters}){$return};";
        }, $class->getImmediateMethods(AdapterReflectionMethod::IS_PUBLIC));
        sort($methods);
        return $methods ? implode("\n", $methods) . "\n" : "";
    }

    private function style(): SymfonyStyle
    {
        /** @var SymfonyStyle */
        return $this->style;
    }
}
