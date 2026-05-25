<?php


namespace Core\Responder;


use Core\Utils\FlashMessage;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class TwigViewExtension extends AbstractExtension
{
    /**
     * Expose base url as set in .env
     *
     * @return string
     */
    public function base_url(): string {
        return BASE_URL;
    }

    /**
     * Transient messages
     *
     * @param string $key
     * @return array
     */
    public function flash(string $key): array {
        if (FlashMessage::exists()){
            $data = FlashMessage::get();
            $msg = [];
            if (array_key_exists($key, $data)){
                FlashMessage::clear();
                if (is_array($data[$key])){
                    foreach($data as $d){
                        $msg[] = $d;
                    }
                } else {
                    $msg[] = $data[$key];
                }
                return $msg;
            }
        } //-- IF

        return [];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('base_url',[$this,'base_url']),
            new TwigFunction('flash',[$this,'flash'])
        ];
    }

}